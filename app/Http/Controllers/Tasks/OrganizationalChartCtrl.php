<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Tasks\OrgChart\OrgChartCol;
use App\Models\Tasks\OrgChart\OrgChartHead;
use App\Models\Tasks\OrgChart\OrgChartRow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrganizationalChartCtrl extends Controller
{

    protected $jobClassificationOrder = [
        'm6' => 1,
        'm5' => 2,
        'm4' => 3,
        'm3' => 4,
        'm2' => 5,
        'm1' => 6,
        's5' => 7,
        's4' => 8,
        's3' => 9,
        's2' => 10,
        's1' => 11,
        'a5' => 12,
        'a4' => 13,
        'a3' => 14,
        'a2' => 15,
        'a1' => 16,
        'c4' => 17,
        'c3' => 18,
        'c2' => 19,
        'c1' => 20,
        'd5' => 21,
        'd4' => 22,
        'd3' => 23,
        'd2' => 24,
        'd1' => 25,
    ];

    protected $rules = [
        'org_name' => ['required'],
        'Branches' => ['required'],
    ];

    protected $messages = [
        'org_name.required' => 'Organizational Name/Title is required!',
        'Branches.required' => 'Please indicate branch/division!',
    ];

    //
    public function rowTitle($levelid)
    {
        $arr = (array) [
            '1' => 'Executive',
            '2' => 'Manager',
            '3' => 'Supervisor',
            '4' => 'Rank & File',
            '4.1' => 'Consultant',
        ];

        return $arr[$levelid];
    }

    public function index()
    {
        $data = OrgChartHead::where('status', '=', 0)
            ->orderBy('Division')
            ->get();

        return response()->json($data);
    }

    public function getJobDescription($employee_id)
    {
        $ee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname), ', ', RTRIM(Fname),' ', RTRIM(LEFT(Mname,1)), '. ') as Wname"), DB::raw('RTRIM(tEmployee.Positn) as Positn'), 'tEmployee.LevelID', DB::raw("RTRIM(tEmployee.job_classification) as job_classification"))
            ->where('EmpID', '=', $employee_id)
            ->first();

        if (!empty($ee_info)) {

            $jd = (array) [
                (object) [
                    'attribute' => 'No job description profiled!',
                    'uid' => 00
                ]
            ];

            $eval_head = EvaluatorHead::select('tEvaluatorhead.HeadID')
                ->where('tEvaluatorhead.EmpID', '=', $employee_id)
                ->orderBy('tEvaluatorhead.HeadID', 'desc')
                ->first();

            if (!empty($eval_head)) {
                $jd = EvaluatorBody::select('attribute', 'uid')
                    ->where('headuid', '=', $eval_head->HeadID)
                    ->where('empid', '=', $employee_id)
                    ->orderBy('uid', 'asc')
                    ->get();
            }

            return response()->json(['jd' => $jd, 'ee_details' => $ee_info]);
        }

        return response()->json(['message' => 'Employee not found, please try again!'], 400);
    }

    public function getOrganizationData($head_uid)
    {

        $current_date = date('Y-m-d');

        $head = OrgChartHead::where('status', '=', 0)
            ->where('head_uid', '=', $head_uid)
            ->first();

        if (!empty($head)) {

            $row_data = OrgChartRow::select('row', 'title')
                ->where('head_uid', '=', $head_uid)
                ->orderBy('row', 'asc')
                ->get();

            // set
            $employees = OrgChartCol::selectRaw(
                "tEmployee.EmpID as empid,
                CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.' ) as Name,
                RTRIM(tEmployee.Positn) as Position,
                table_org_chart_cols.col,
                table_org_chart_cols.row,
                tEmployee.dHired,
                RTRIM(tEmployee.job_classification) as job_classification,
                (SELECT img_src from tEmployee where EmpID = tLBT_Users.Supervisor) as img_visor,
                tEmployee.img_src"
            )
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.employee_id')
                ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
                ->where('tEmployee.eRem', '=', 'Active')
                ->where(function ($query) use ($current_date) {
                    $query->where('tEmployee.separatedate', '=', null)
                        ->orWhereDate('tEmployee.separatedate', '>', $current_date);
                })
                ->where('table_org_chart_cols.head_uid', '=', $head_uid)
                ->orderByRaw("CASE
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm6' THEN 1
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm5' THEN 2
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm4' THEN 3
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm3' THEN 4
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm2' THEN 5
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm1' THEN 6
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's5' THEN 7
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's4' THEN 8
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's3' THEN 9
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's2' THEN 10
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's1' THEN 11
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a5' THEN 12
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a4' THEN 13
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a3' THEN 14
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a2' THEN 15
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a1' THEN 16
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c4' THEN 17
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c3' THEN 18
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c2' THEN 19
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c1' THEN 20
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd5' THEN 21
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd4' THEN 22
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd3' THEN 23
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd2' THEN 24
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd1' THEN 25
                    ELSE 999
                END")
                ->orderBy('tEmployee.dHired', 'asc')
                ->orderBy('tEmployee.Wname', 'asc')
                ->get();

            $head->rows = $row_data;
            $head->cols = $employees;

            return response()->json($head);
        }

        return response()->json(['messsage' => 'No data found for this organization.'], 400);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            DB::beginTransaction();

            if ($this->checkIfDuplicate($request)) {
                DB::rollBack();
                return response()->json(['message' => 'An organizational chart already exists for this branch and department. Please edit the existing chart.'], 409);
            }


            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'ENTRY OF ORG CHART FOR ' . strtoupper($request->Branches),
                'UserID' => $request->UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            //start saving
            $org_head = OrgChartHead::updateOrCreate(
                ['head_uid' => $request?->head_uid],
                [
                    'division' => trim($request->Branches),
                    'org_name' => $request->org_name,
                    'Department' => trim($request->Department ?? '')
                ]
            );

            if ($org_head) {
                try {

                    //delete
                    OrgChartCol::where('head_uid', $org_head->head_uid)
                        ->delete();

                    OrgChartRow::where('head_uid', $org_head->head_uid)
                        ->delete();

                    foreach ($request->rows as $value) {

                        $data_to_save = (array) [
                            'head_uid' => $org_head->head_uid,
                            'row' => $value['row'],
                            'title' => $this->rowTitle($value['row'])
                        ];

                        OrgChartRow::create($data_to_save);
                    }

                    //set
                    foreach ($request->cols as $value) {

                        $data_to_save = (array) [
                            'head_uid' => $org_head->head_uid,
                            'row' => $value['row'],
                            'col' => $value['col'],
                            'employee_id' => $value['empid'],
                        ];

                        OrgChartCol::create($data_to_save);
                    }
                } catch (QueryException $e) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Error: ' . $e->getMessage(),
                    ]);
                }

                DB::commit();
                return response()->json(['message' => 'You have successfully profiled ' . $request->org_name . ' for ' . $request->Branches]);
            }
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function checkIfDuplicate(object $data)
    {
        $query = OrgChartHead::where('status', '=', 0)
            ->whereRaw("UPPER(LTRIM(RTRIM(division))) = ?", [strtoupper(trim($data->Branches ?? ''))])
            ->whereRaw("UPPER(LTRIM(RTRIM(COALESCE(Department, '')))) = ?", [strtoupper(trim($data->Department ?? ''))]);

        if (!empty($data->head_uid)) {
            $query->where('head_uid', '!=', $data->head_uid);
        }

        // Hold the matching key range for this transaction, including new entries.
        return $query->lockForUpdate()->first() !== null;
    }

    public function setOrganizationalData(Request $request)
    {
        $current_date = date('Y-m-d');
        $division = trim($request?->Branches);
        $department = trim($request?->Department);

        if (!$division) {
            return response()->json(['message' => 'Please indicate division!'], 400);
        }

        //get unique rows available
        $rows = EmployeeInformation::select('LevelID as row')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $division);

        if ($department) {
            $rows->where('Department', '=', $department);
        }

        $row_data = $rows->distinct('LevelID')
            ->orderBy('LevelID', 'asc')
            ->get();

        //set
        $employee_data = EmployeeInformation::selectRaw(
            "tEmployee.EmpID as empid,
            CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.' ) as Name,
            RTRIM(tEmployee.Positn) as Position,
            COALESCE(NULLIF(NULLIF(LTRIM(RTRIM(CAST(tLBT_Users.Supervisor AS nvarchar(255)))), '0'), ''), NULLIF(NULLIF(LTRIM(RTRIM(CAST(tLBT_Users.Manager AS nvarchar(255)))), '0'), ''), NULLIF(NULLIF(LTRIM(RTRIM(CAST(tLBT_Users.Executive1 AS nvarchar(255)))), '0'), ''), NULLIF(NULLIF(LTRIM(RTRIM(CAST(tLBT_Users.Executive2 AS nvarchar(255)))), '0'), ''), NULLIF(NULLIF(LTRIM(RTRIM(CAST(tLBT_Users.Executive3 AS nvarchar(255)))), '0'), ''), '0') as col,
            tEmployee.LevelID as row,
            RTRIM(tEmployee.job_classification) as job_classification,
            tEmployee.img_src,
            tEmployee.dHired,
            (SELECT img_src from tEmployee where EmpID = tLBT_Users.Supervisor) as img_visor"
        )
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) use ($current_date) {
                $query->where('tEmployee.separatedate', '=', null)
                    ->orWhereDate('tEmployee.separatedate', '>', $current_date);
            })
            ->where('tEmployee.Division', '=', $division);

        if ($department) {
            $employee_data->where('tEmployee.Department', '=', $department);
        }

        $employees = $employee_data->orderBy('tEmployee.job_classification', 'asc')
            ->orderBy('tEmployee.dHired', 'asc')
            ->orderByRaw("CASE
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm6' THEN 1
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm5' THEN 2
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm4' THEN 3
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm3' THEN 4
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm2' THEN 5
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm1' THEN 6
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's5' THEN 7
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's4' THEN 8
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's3' THEN 9
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's2' THEN 10
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's1' THEN 11
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a5' THEN 12
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a4' THEN 13
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a3' THEN 14
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a2' THEN 15
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a1' THEN 16
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c4' THEN 17
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c3' THEN 18
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c2' THEN 19
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c1' THEN 20
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd5' THEN 21
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd4' THEN 22
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd3' THEN 23
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd2' THEN 24
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd1' THEN 25
                    ELSE 999
                END")
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        if (count($employees) == 0 || count($row_data) == 0) {
            return response()->json(['message' => 'No employees found for this ' . ($department ? 'department' : 'branch') . ', please try again!'], 400);
        }

        return response()->json(['rows' => $row_data, 'cols' => $employees]);
    }

    public function printOrganizationalChart($uid)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');
        $current_date = date('Y-m-d');

        $head = OrgChartHead::where('status', '=', 0)
            ->where('head_uid', '=', $uid)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'No Data Found, Failed to Print!'], 400);
        }

        $row_data = OrgChartRow::select('row', 'title')
            ->where('head_uid', '=', $uid)
            ->orderBy('row', 'asc')
            ->get();

        foreach ($row_data as &$value) {

            $Level = $value->row;
            $value->level = $Level;

            // set
            $employees = OrgChartCol::select(
                DB::raw("table_org_chart_cols.col as Supervisor"),
                DB::raw("(SELECT img_src from tEmployee where EmpID = table_org_chart_cols.col) as img_visor")
            )
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.col')
                ->where('tEmployee.eRem', '=', 'Active')
                ->where('table_org_chart_cols.row', '=', $Level)
                ->where('table_org_chart_cols.head_uid', '=', $uid)
                ->distinct('table_org_chart_cols.col')
                ->get();

            if ($Level == 1) {
                foreach ($employees as &$ee) {
                    $image = EmployeeInformation::select('img_src')
                        ->where('EmpID', '=', 5)
                        ->first();
                    $ee->img_visor = $image->img_src;
                }
            }

            $value->row = $employees;

            foreach ($value->row as &$employees_under) {
                $under = OrgChartCol::select(
                    DB::raw("RTRIM(CONCAT(Lname, ', ', Fname, ' ', LEFT(Mname,1), '.')) as name"),
                    DB::raw("RTRIM(tEmployee.Positn) as position"),
                    DB::raw("RTRIM(tEmployee.job_classification) as job_classification"),
                    "img_src",
                )
                    ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.employee_id')
                    ->where('eRem', 'Active')
                    ->where(function ($query) use ($current_date) {
                        $query->where('tEmployee.separatedate', '=', null)
                            ->orWhereDate('tEmployee.separatedate', '>', $current_date);
                    })
                    ->where('head_uid', '=', $uid)
                    ->where('row', '=', $Level)
                    ->where('col', '=', $employees_under->Supervisor)
                    ->orderByRaw("CASE
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm6' THEN 1
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm5' THEN 2
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm4' THEN 3
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm3' THEN 4
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm2' THEN 5
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm1' THEN 6
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's5' THEN 7
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's4' THEN 8
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's3' THEN 9
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's2' THEN 10
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's1' THEN 11
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a5' THEN 12
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a4' THEN 13
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a3' THEN 14
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a2' THEN 15
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a1' THEN 16
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c4' THEN 17
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c3' THEN 18
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c2' THEN 19
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c1' THEN 20
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd5' THEN 21
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd4' THEN 22
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd3' THEN 23
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd2' THEN 24
                        WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd1' THEN 25
                        ELSE 999
                    END")
                    ->orderBy('tEmployee.wname', 'asc')
                    ->get();

                $employees_under->under = $under;
            }
        }

        $pdf = Pdf::loadView('OrgChart.print-org-chart2', ['head' => $head, 'rows' => $row_data])->setPaper('letter', 'landscape');
        return $pdf->stream('Organizational_Chart_' . $uid . '.pdf');
    }

    public function printOrganizationalChart1($uid)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');
        $current_date = date('Y-m-d');

        $head = OrgChartHead::where('status', '=', 0)
            ->where('head_uid', '=', $uid)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'No Data Found, Failed to Print!'], 400);
        }

        $row_data = OrgChartRow::select('row', 'title')
            ->where('head_uid', '=', $uid)
            ->orderBy('row', 'asc')
            ->get();

        $employees = OrgChartCol::selectRaw(
            "tEmployee.EmpID as empid,
                CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.' ) as Name,
                RTRIM(tEmployee.Positn) as Position,
                table_org_chart_cols.col,
                table_org_chart_cols.row,
                tEmployee.dHired,
                RTRIM(tEmployee.job_classification) as job_classification,
                (SELECT img_src from tEmployee where EmpID = tLBT_Users.Supervisor) as img_visor,
                tEmployee.img_src"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.employee_id')
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) use ($current_date) {
                $query->where('tEmployee.separatedate', '=', null)
                    ->orWhereDate('tEmployee.separatedate', '>', $current_date);
            })
            ->where('table_org_chart_cols.head_uid', '=', $uid)
            ->orderByRaw("CASE
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm6' THEN 1
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm5' THEN 2
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm4' THEN 3
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm3' THEN 4
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm2' THEN 5
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'm1' THEN 6
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's5' THEN 7
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's4' THEN 8
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's3' THEN 9
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's2' THEN 10
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 's1' THEN 11
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a5' THEN 12
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a4' THEN 13
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a3' THEN 14
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a2' THEN 15
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'a1' THEN 16
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c4' THEN 17
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c3' THEN 18
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c2' THEN 19
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'c1' THEN 20
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd5' THEN 21
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd4' THEN 22
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd3' THEN 23
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd2' THEN 24
                    WHEN LOWER(RTRIM(tEmployee.job_classification)) = 'd1' THEN 25
                    ELSE 999
                END")
            ->orderBy('tEmployee.dHired', 'asc')
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        $head->rows = $row_data;
        $head->cols = $employees;

        // return $head;

        $pdf = Pdf::loadView('OrgChart.print-org-chart-3', ['head' => $head])
            ->setPaper('letter', 'landscape');
        return $pdf->stream("Organizational_Chart_{$uid}_pdf");
    }

    public function getEmployeesForSelection()
    {
        $current_date = date('Y-m-d');

        $employees = EmployeeInformation::selectRaw(
            "tEmployee.EmpID as empid,
            CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.' ) as Name,
            RTRIM(tEmployee.Positn) as Position,
            tLBT_Users.Supervisor as col,
            RTRIM(tEmployee.job_classification) as job_classification,
            tEmployee.LevelID as row,
            tEmployee.img_src"
        )
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) use ($current_date) {
                $query->where('tEmployee.separatedate', '=', null)
                    ->orWhereDate('tEmployee.separatedate', '>', $current_date);
            })
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        return response()->json($employees);
    }

    public function removeOrgChart(Request $request)
    {
        $is_existing = OrgChartHead::find($request->head_uid);

        if (empty($is_existing)) {
            return response()->json(['message' => 'No data found, please try again!'], 400);
        }
        try {
            DB::beginTransaction();
            $is_existing->update(['status' => 1]);

            app(TransactionHistoryService::class)->record((object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'REMOVAL OF ORG CHART FOR ' . strtoupper($is_existing->division),
                'UserID' => $request->UserID,
            ]);

            DB::commit();
            return response()->json(['message' => 'Organizational chart has been removed!']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to remove organizational chart, please try again!'], 400);
        }
    }
}
