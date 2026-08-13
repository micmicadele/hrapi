<?php

namespace App\Http\Controllers\Library;

use App\Services\Common\EmployeeLookupService;
use App\Http\Controllers\Controller;
use App\Models\Libraries\Contractuals;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\Tasks\TimeLogsNitGen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ContractualsCtrl extends Controller
{
    protected $rules = [
        'firstname' => ['required', 'string'],
        'lastname' => ['required', 'string'],
        'type' => ['required'],
    ];

    protected $messages = [
        'firstname.required' => 'Please indicate first name!',
        'lastname.required' => 'Please indicate last name!',
        'type.required' => 'Please indicate type!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $contractuals = Contractuals::orderBy('empid', 'desc')
            ->where('is_active', 1)
            ->get();

        return response()->json($contractuals);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if (is_null($request?->empid)) {
            $request['added_on'] = date('Y-m-d');
        } {
            $request['updated_on'] = date('Y-m-d');
        }

        $ranges = (array) [
            'fav' => [6000, 7000],
            'sec' => [8000, 9000],
            'intern' => [5000, 5999],
        ];

        $range = $ranges[($request?->type)];

        $employee_id = is_null($request?->empid) ? $this->determineEmployeeID($request->type, $range) : $request?->empid;

        $is_existing = $this->checkIfDuplicate($request->firstname, $request->lastname, $request->type, $employee_id);

        if ($is_existing) {
            return response()->json(['message' => 'Personnel has already been profiled.'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            //set empid
            $request['empid'] = $employee_id;

            Contractuals::updateOrCreate(
                ['empid' => $employee_id],
                $request->all()
                    +
                    [
                        'updated_on' => date('Y-m-d')
                    ],
            );

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Saving successful!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = Contractuals::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Personnel not found.'], 400);
            }

            if ($data->is_active == 0) {
                return response()->json(['message' => 'Personnel is inactive.'], 400);
            }

            return response()->json($data);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function checkIfDuplicate(string $firstname, string $lastname, $type, $empid = 0)
    {
        $is_duplicate = false;

        $contractuals = Contractuals::select('empid')
            ->where('firstname', $firstname)
            ->where('lastname', $lastname)
            ->where('type', $type)
            ->where('empid', '!=', $empid)
            ->where('is_active', 1)
            ->first();

        if (!empty($contractuals)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }

    public function determineEmployeeID(string $type, array $id_range)
    {
        $Employee_ID = Contractuals::where('type', '=', $type)
            ->whereBetween('empid', $id_range)
            ->max(DB::raw('CAST(empid as int)'));

        if ($Employee_ID == 0) {
            return $id_range[0] + 1;
        }

        return floatval($Employee_ID) + 1;
    }

    public function tagAsInactive($id)
    {
        try {
            $contractuals = Contractuals::find($id);

            if (empty($contractuals)) {
                return response()->json(['message' => 'Personnel not found.'], 400);
            }

            $contractuals->update([
                'is_active' => 0,
            ]);

            return response()->json(['message' => 'Personnel has been tagged as inactive.']);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function fetchLogs(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'Employee' => ['required'],
                'dateFrom' => ['required'],
                'dateTo' => ['required'],
            ],
            messages: [
                'Employee.required' => 'Please indicate personnel!',
                'dateFrom.required' => 'Please indicate complete date period!',
                'dateTo.required' => 'Please indicate complete date period!',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            $contractuals = Contractuals::find($request->Employee);

            if (empty($contractuals)) {
                return response()->json(['message' => 'Personnel not found, please try again!'], 400);
            }

            if ($contractuals->type == 'sec') {
                $query = TimeLogsNitGen::select('TransactionTime')
                    ->whereBetween(DB::raw('CAST(TransactionTime as date)'), [$request->dateFrom, $request->dateTo])
                    ->where('userid', '=', $request->Employee)
                    ->orderBy('TransactionTime');
            } else {
                $query = TDTRBranch::selectRaw('trdate, in1, out1, in2, out2, in1brcode, out1brcode, in2brcode, out2brcode')
                    ->where('empid', '=', $request->Employee)
                    ->whereBetween(DB::raw('CAST(trdate as date)'), [$request->dateFrom, $request->dateTo])
                    ->whereNotNull('in1')
                    ->orderBy('trdate');
            }

            $logs = $query->get();

            if (count($logs) == 0) {
                return response()->json(['message' => 'No logs found, please try a different date period.'], 400);
            }

            if ($contractuals->type == 'intern') {
                // $sched = TimeSchedLibrary::where()
                // $contractuals->schedule

                foreach ($logs as &$log) {
                    $allowance = (float) $contractuals->allowance; //daily so /8/60

                    $log->allowance = $allowance;
                }
            }

            $signatories = (object) [
                'preparedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->prepBy),
                'checkedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->checkedBy),
                'approvedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->approvedBy),
            ];

            if ($request->reporttype == 'print') {
                $pdf = Pdf::loadView('TimeKeeper.print_dtr_per_emp_' . $contractuals->type, [
                    'head' => $contractuals,
                    'data' => $logs,
                    'signatories' => $signatories,
                ])->setPaper('legal', 'portrait');

                return $pdf->stream("DTR_" . $request->empid . "_" . $request->dateFrom . "_" . $request->dateTo . ".pdf");
            }

            return response()->json(['head' => $contractuals, 'logs' => $logs]);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }
}
