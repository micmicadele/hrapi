<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DBConfigController;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\TimeLogsNitGen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimeLogsExtractorCtrl extends Controller
{
    private DBConfigController $db_conn;
    public function __construct()
    {
        $this->db_conn = new DBConfigController();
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

        $transactTime = $this->db_conn->checkDatabaseConnection(new TimeLogsNitGen());

        $transactTime::select('TransactionTime')
            ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
            ->orderBy('TransactionTime', 'desc')
            ->first();

        if (
            is_null($transactTime) || empty
        ($transactTime->TransactionTime)
        ) {
            return response()->json([
                'message' => 'Time keeper not updated from selected date range!'
            ], 400);
        }

        $records = $this->db_conn->checkDatabaseConnection(new TimeLogsNitGen());

        $records::select(
            'UserIDIndex',
            'TransactionTime',
            'UserID',
            'TerminalID',
            'AuthType'
        )
            ->where('UserID', '>', 0)
            ->whereRaw('CAST(TransactionTime AS date) >= ?', [$dateFrom])
            ->whereRaw('CAST(TransactionTime AS date) <= ?', [$dateTo])
            ->orderBy('UserID')
            ->orderBy('TransactionTime')
            ->get();

        if (empty($records)) {
            return response()->json(['message' => 'No record found!'], 400);
        }

        $wRecord = [];
        foreach ($records as $record) {
            $userIdIndex = $record->UserIDIndex;
            $dateTime = $record->TransactionTime;
            $userId = $record->UserID;
            $empId = $record->UserID;
            $terminalId = $record->TerminalID;
            $authType = $record->AuthType;

            $Wname = $this->db_conn->checkDatabaseConnection(new tEmployee());

            trim($Wname::where('EmpID', $empId)->value('Wname') ?? '');

            if ($Wname == '' || $Wname == null) {
                $Wname = DB::connection('nitgen')->table('NGAC_USERINFO')->where('ID', $empId)->value('Name');
            }

            //Check Data if already posted
            $branchRecord = $this->db_conn->checkDatabaseConnection(new TDTRBranch());

            $branchRecord::where('EmpID', $empId)
                ->whereRaw('CAST(trdate AS DATE) >= ?', [$dateTime])
                ->where('posted', 1)
                ->orderBy('trdate')
                ->first();

            if (!$branchRecord) {
                $authLogRecord = $this->db_conn->checkDatabaseConnection(new TimeLogsNitGen());
                $authLogRecord::where('UserID', $userId)
                    ->where('TransactionTime', $dateTime)
                    ->first();
                if (!$authLogRecord) {
                    $wRecord['info'][] = [
                        'UserID' => $userId,
                        'DateTime' => $dateTime,
                        'Wname' => $Wname,
                    ];
                    // try {

                    //     $wRecord['info'][] = [
                    //         'UserID' => $userId,
                    //         'DateTime' => $dateTime,
                    //         'Wname' => $Wname,
                    //     ];

                    //     DB::connection('sqlsrv')->beginTransaction();

                    //     $this->db_conn->checkDatabaseConnection(new TimeLogsNitGen())::create([
                    //         'UserIDIndex' => $userIdIndex,
                    //         'TransactionTime' => $dateTime,
                    //         'UserID' => $userId,
                    //         'TerminalID' => $terminalId,
                    //         'AuthType' => $authType,
                    //         'AuthResult' => 0,
                    //     ]);

                    //     DB::connection('sqlsrv')->commit();

                    // } catch (\Exception $e) {
                    //     DB::connection('sqlsrv')->rollBack();
                    //     return response()->json([
                    //         'message' => $e->getMessage(),
                    //     ], 500);
                    // }
                }
            }

        }
        if (empty($wRecord)) {
            return response()->json(['message' => 'No new record found on the selected date range!'], 404);
        }
        return $wRecord;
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

            foreach ($nitgen as $key => $logs) {

                if ($key <= 3) {
                    $cols = (array) [
                        0 => 'in1',
                        1 => 'out1',
                        2 => 'in2',
                        3 => 'out2',
                    ];

                    $tr_data = TDTRBranch::find($ee->uniqueid);

                    if (is_null($ee[$cols[$key]]) && !empty($tr_data)) {
                        $tr_data->update([$cols[$key] => $logs->TransactionTime]);
                        array_push($affected, ['date' => $tr_data->trdate, 'empid' => $tr_data->empid, 'key' => $key, 'log_col' => $cols[$key], 'log_new' => $logs->TransactionTime]);
                    }
                }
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
