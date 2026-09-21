<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DBConfigController;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\TimeLogsNitGen;
use App\Services\Common\PunchDeduplicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TimeLogsExtractorCtrl extends Controller
{
    private DBConfigController $db_conn;
    private PunchDeduplicationService $punchDeduplication;

    public function __construct()
    {
        $this->db_conn = new DBConfigController();
        $this->punchDeduplication = app(PunchDeduplicationService::class);
    }

    private function buildPunchSet($devicePunchTimes, ?object $existingRow): array
    {
        $punches = $devicePunchTimes
            ->map(fn($time) => ['time' => $time, 'genuine' => true])
            ->all();

        if (!empty($existingRow) && trim((string) ($existingRow->Notes ?? '')) === 'Face Bio Log') {
            foreach (['in1', 'out1', 'in2', 'out2'] as $column) {
                if (!empty($existingRow->$column)) {
                    $punches[] = ['time' => $existingRow->$column, 'genuine' => true];
                }
            }
        }

        return $punches;
    }
    /**
     * Display a listing of the resource.
     */
    public function extract($brcode, $dateFrom, $dateTo)
    {
        $conn_established = $this->db_conn->checkConnectionOfServer();

        if (!$conn_established) {
            return response()->json(['message' => 'Failed to establish connection with server, please try again. If issue persists please contact MIS'], 400);
        }

        if (array_key_exists($brcode, config('database.connections'))) {
            $connection = DB::connection($brcode);
            $connection->getPdo();
        } else {
            $nitgenModel = $this->db_conn->checkDatabaseConnection(
                new TimeLogsNitGen()
            );

            if (!$nitgenModel) {
                return response()->json([
                    'message' => 'Failed to establish connection with Nitgen database.'
                ], 400);
            }

            $connection = $nitgenModel->getConnection();
        }
        // $nitgenModel = $this->db_conn->checkDatabaseConnection(new TimeLogsNitGen());

        $dtrBranchModel = $this->db_conn->checkDatabaseConnection(new TDTRBranch());
        $tEmployeeModel = $this->db_conn->checkDatabaseConnection(new tEmployee());
        $dateNow = Carbon::now()->format('Y-m-d 00:00:00.000');
        // $transactTime = $nitgenModel::select('TransactionTime')
        // ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
        // ->orderBy('TransactionTime', 'desc')
        // ->first();
        $transactTime = $connection->table('NGAC_AUTHLOG')
            ->select('TransactionTime')
            ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
            ->orderBy('TransactionTime', 'desc')
            ->first();

        if (
            is_null($transactTime) || empty($transactTime->TransactionTime)
        ) {
            return response()->json([
                'message' => 'Time keeper not updated from selected date range!'
            ], 400);
        }
        /// TDTR Branch
        $tdtRecords = $dtrBranchModel::whereBetween('trdate', [$dateFrom, $dateTo])
            ->whereNotNull('in1')
            ->whereNotNull('out1')
            ->whereNotNull('in2')
            ->whereNotNull('out2')
            ->where('empid', '>', 0)
            ->where('posted', '!=', 1)
            ->orderBy('trdate')
            ->orderBy('empid')
            ->select('empid', 'in1', 'out1', 'in2', 'out2', 'trdate', 'uniqueid', 'Notes')
            ->get();
        $wRecord = [];
        foreach ($tdtRecords as $records) {
            $empId = str_pad($records->empid, 4, '0', STR_PAD_LEFT);
            $in1 = $records->in1;
            $out1 = $records->out1;
            $in2 = $records->in2;
            $out2 = $records->out2;
            $trdate = $records->trdate;
            $uniqueid = $records->uniqueid;
            $Notes = $records->Notes;

            $authType = $records->AuthType;
            $terminalId = $records->TerminalID;
            $userIdIndex = DB::connection('nitgen')->table('NGAC_USERINFO')->where('ID', $empId)->value('IndexKey') ?? 0;

            $Wname = trim($tEmployeeModel::where('EmpID', $empId)->value('Wname') ?? '');

            if ($Wname == '' || $Wname == null) {
                $Wname = DB::connection('nitgen')->table('NGAC_USERINFO')->where('ID', $empId)->value('Name');
                if ($Wname == '' || $Wname == null) {
                    $Wname = DB::connection('sqlsrv')->table('tContractual')->where('empid', $empId)
                        ->value('fullname');
                }
            }
            ///Check logs within nitgen
            $timesToCheck = [$in1, $out1, $in2, $out2];

            foreach ($timesToCheck as $time) {

                if (!$time)
                    // skip if null
                    continue;

                $logExists = $connection->table('NGAC_AUTHLOG')->where('UserID', $empId)
                    ->where('TransactionTime', $time)
                    ->select('UserIDIndex', 'TerminalID', 'AuthType')
                    ->exists();

                ///Save logs from tdtr into nitgen

                if (!$logExists && $Notes != 'Face Bio Log') {

                    try {
                        DB::connection('sqlsrv')->beginTransaction();
                        $save = [
                            'UserIDIndex' => $userIdIndex,
                            'UserID' => $empId,
                            'TransactionTime' => $time,
                            'ServerRecordTime' => $dateNow,
                            'TerminalID' => $terminalId ?? 0,
                            'AuthType' => $authType ?? 0,
                            'AuthResult' => 0,
                            'FunctionKey' => 0,
                            'Reserved' => 0,
                            'LogType' => 1,
                            'TempValue' => 0,
                            'MinIndex' => 0,
                        ];
                        $wRecord[] = [
                            'UserID' => $empId,
                            'DateTime' => $time,
                            'Wname' => $Wname ?? '',
                        ];
                        $connection->table('NGAC_AUTHLOG')->insert($save);
                        DB::connection('sqlsrv')->commit();
                    } catch (\Exception $e) {
                        DB::connection('sqlsrv')->rollBack();
                        return response()->json([
                            'message' => $e->getMessage(),
                        ], 500);
                    }
                }
            }
        }

        $records = $connection->table('NGAC_AUTHLOG')
            ->select(
                'UserIDIndex',
                'TransactionTime',
                'UserID',
                'TerminalID',
                'AuthType'
            )
            ->whereRaw('CAST(TransactionTime AS date) >= ?', [$dateFrom])
            ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
            ->orderBy('UserID')
            ->orderBy('TransactionTime')
            ->get();

        if (count($records) == 0) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        $grouped = $records->groupBy(function ($item) {
            return $item->UserID . '_' . date('Y-m-d', strtotime($item->TransactionTime));
        })->map(function ($group) {
            return (object) [
                'UserIDIndex' => $group->first()->UserIDIndex,
                'TerminalID' => $group->first()->TerminalID,
                'AuthType' => $group->first()->AuthType,
                'UserID' => $group->first()->UserID,
                'TransactionTime' => date('Y-m-d', strtotime($group->first()->TransactionTime)),
                'transactions' => $group->pluck('TransactionTime')->sort()->values()
            ];
        });

        foreach ($grouped as $group) {
            $userIdIndex = $group->UserIDIndex;
            $dateTime = $group->TransactionTime;
            $empId = (int) $group->UserID;
            $terminalId = $group->TerminalID;
            $authType = $group->AuthType;
            $transDate = date('Y-m-d 00:00:00.000', strtotime($dateTime));
            $pyear = date('Y', strtotime($dateTime));
            $pmonth = Carbon::parse($dateTime)->addMonth()->format('F');
            //Check Data on tdtr
            $dtrRecord = $dtrBranchModel::where('EmpID', $empId)
                ->whereRaw('CAST(trdate AS DATE) = ?', [$transDate])
                ->orderBy('trdate')
                ->first();

            // Finalized/paid day - never auto-rewrite. Corrections for these
            // go through the normal time-adjustment process instead.
            if (!empty($dtrRecord) && (int) $dtrRecord->posted === 1) {
                continue;
            }

            $punchSet = $this->buildPunchSet($group->transactions, $dtrRecord);
            $mapped = $this->punchDeduplication->process($punchSet);

            $record = [
                "empid" => $empId,
                "in1" => $mapped['in1']?->format('Y-m-d H:i:s.v'),
                "out1" => $mapped['out1']?->format('Y-m-d H:i:s.v'),
                "in2" => $mapped['in2']?->format('Y-m-d H:i:s.v'),
                "out2" => $mapped['out2']?->format('Y-m-d H:i:s.v'),
                "trdate" => $transDate,
                'pmonth' => $pmonth ?? null,
                'pyear' => $pyear ?? null,
            ];

            if ($mapped['flag']) {
                $existingRemarks = trim((string) ($dtrRecord?->Remarks ?? ''));
                $record['Remarks'] = $existingRemarks
                    ? $existingRemarks . ' | ' . $mapped['flag']
                    : $mapped['flag'];
            }

            try {
                DB::connection('sqlsrv')->beginTransaction();

                if (empty($dtrRecord)) {
                    $dtrBranchModel::create($record + [
                        'late' => 0,
                        'ut' => 0,
                        'otcode' => 0,
                        'ot' => 0,
                        'nd' => 0,
                        'absent' => 0.0,
                        'sl' => 0.0,
                        'el' => 0.0,
                        'vl' => 0.0,
                        'bl' => 0.0,
                        'pl' => 0.0,
                        'ml' => 0.0,
                        'sus' => 0.0,
                        'ob' => 0.0,
                        'wfh' => 0.0,
                        'wsus' => 0,
                        "timeid" => 0,
                        'hol' => 0.0,
                        'Remarks' => $record['Remarks'] ?? '',
                        'posted' => 0,
                        'modified' => 0,
                    ]);
                } else {
                    $dtrBranchModel::where('uniqueid', $dtrRecord->uniqueid)->update($record);
                }

                DB::connection('sqlsrv')->commit();
            } catch (\Exception $e) {
                DB::connection('sqlsrv')->rollBack();
                Log::error("Failed to sync DTR record for EmpID {$empId} on {$transDate}: " . $e->getMessage());
            }
        }

        foreach ($records as $record) {
            $userIdIndex = $record->UserIDIndex;
            $dateTime = $record->TransactionTime;
            $userId = $record->UserID;
            $empId = (int) $record->UserID;
            $terminalId = $record->TerminalID;
            $authType = $record->AuthType;
            $transDate = date('Y-m-d 00:00:00.000', strtotime($dateTime));

            $Wname = trim($tEmployeeModel::where('EmpID', $empId)->value('Wname') ?? '');

            if ($Wname == '' || $Wname == null) {
                $Wname = DB::connection('nitgen')->table('NGAC_USERINFO')->where('ID', $empId)->value('Name');
            }

            //Check Data if already posted
            $branchRecord = $dtrBranchModel::where('EmpID', $empId)
                ->whereRaw('CAST(trdate AS DATE) = ?', [$dateTime])
                ->where('posted', 1)
                ->orderBy('trdate')
                ->first();


            if (!$branchRecord) {
                $authLogRecord = $connection->table('NGAC_AUTHLOG')
                    ->where('UserID', $userId)
                    ->where('TransactionTime', $dateTime)
                    ->first();


                if (!$authLogRecord) {
                    try {
                        if ($userId > 0) {
                            $wRecord[] = [
                                'UserID' => $userId,
                                'DateTime' => $dateTime,
                                'Wname' => $Wname,
                            ];
                        }

                        DB::connection('sqlsrv')->beginTransaction();

                        $connection->table('NGAC_AUTHLOG')
                            ->insert([
                                'UserIDIndex' => $userIdIndex,
                                'TransactionTime' => $dateTime,
                                'UserID' => $userId,
                                'TerminalID' => $terminalId,
                                'AuthType' => $authType,
                                'AuthResult' => 0,
                            ]);

                        DB::connection('sqlsrv')->commit();
                    } catch (\Exception $e) {
                        DB::connection('sqlsrv')->rollBack();
                        return response()->json([
                            'message' => $e->getMessage(),
                        ], 500);
                    }
                }
            }
        }
        if (empty($wRecord)) {
            return response()->json(['message' => 'No new record found on the selected date range!'], 404);
        }
        return response()->json(array_values($wRecord), 200);
    }
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $employees = TDTRBranch::select('tDtrBranch.*', 'tEmployee.TimeID')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tDtrBranch.empid')
            ->where('eRem', '=', 'Active')
            ->where('tDtrBranch.empid', '<', 4000)
            ->where('tEmployee.Division', '=', $request->Division)
            ->where('tDtrBranch.posted', '!=', 1)
            ->whereBetween('tDtrBranch.trdate', [$request->from, $request->to])
            ->orderBy('trdate', 'asc')
            ->get();

        $affected = array();

        foreach ($employees as $ee) {
            $nitgen = TimeLogsNitGen::select('TransactionTime', 'UserID')
                ->whereDate('TransactionTime', '=', $ee->trdate)
                ->where(DB::raw('CAST(UserID as int)'), '=', $ee->empid)
                ->orderBy('TransactionTime', 'asc')
                ->get();

            if ($nitgen->isEmpty()) {
                continue;
            }

            $tr_data = TDTRBranch::find($ee->uniqueid);

            if (empty($tr_data)) {
                continue;
            }

            $punchSet = $this->buildPunchSet($nitgen->pluck('TransactionTime'), $ee);
            $mapped = $this->punchDeduplication->process($punchSet);

            $cols = ['in1', 'out1', 'in2', 'out2'];
            $update = [];

            foreach ($cols as $col) {
                $newValue = $mapped[$col]?->format('Y-m-d H:i:s.v');

                if ($newValue !== null && $newValue !== $ee->$col) {
                    $update[$col] = $newValue;
                    array_push($affected, ['date' => $ee->trdate, 'empid' => $ee->empid, 'key' => array_search($col, $cols), 'log_col' => $col, 'log_new' => $newValue]);
                }
            }

            if ($mapped['flag']) {
                $existingRemarks = trim((string) $ee->Remarks);
                $update['Remarks'] = $existingRemarks
                    ? $existingRemarks . ' | ' . $mapped['flag']
                    : $mapped['flag'];
            }

            if (!empty($update)) {
                $tr_data->update($update);
            }
        }

        return response()->json($affected);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
