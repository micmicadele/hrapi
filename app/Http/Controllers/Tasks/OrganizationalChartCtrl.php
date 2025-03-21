<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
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
        ];

        return $arr[$levelid];
    }

    public function index()
    {
        $data = OrgChartHead::orderBy('Division')
            ->get();

        return response()->json($data);
    }

    public function getJobDescription($employee_id)
    {
        $ee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname), ', ', RTRIM(Fname),' ', RTRIM(LEFT(Mname,1)), '. ') as Wname"), DB::raw('RTRIM(tEmployee.Positn) as Positn'), 'tEmployee.LevelID')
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
        $head = OrgChartHead::where('head_uid', '=', $head_uid)
            ->first();

        if (!empty($head)) {

            $row_data = OrgChartRow::select('row', 'title')
                ->where('head_uid', '=', $head_uid)
                ->orderBy('row', 'asc')
                ->get();

            //set
            $employees = OrgChartCol::selectRaw(
                "tEmployee.EmpID as empid,
                CONCAT(RTRIM(tEmployee.Lname), ', ', RTRIM(tEmployee.Fname), ' ', LEFT(tEmployee.Mname,1), '.' ) as Name,
                RTRIM(tEmployee.Positn) as Position,
                tLBT_Users.Supervisor as col,
                tEmployee.LevelID as row,
                (SELECT img_src from tEmployee where EmpID = tLBT_Users.Supervisor) as img_visor,
                tEmployee.img_src"
            )
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.employee_id')
                ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'table_org_chart_cols.EmpID')
                ->where('tEmployee.eRem', '=', 'Active')
                ->where('table_org_chart_cols.head_uid', '=', $head_uid)
                ->orderBy('tEmployee.Wname', 'asc')
                ->get();

            return response()->json(['rows' => $row_data, 'cols' => $employees]);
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
            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'ENTRY OF ORG CHART FOR ' . strtoupper($request->Branches),
                'UserID' => $request->UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            //start saving
            $org_head = OrgChartHead::create([
                'division' => $request->Branches,
                'org_name' => $request->org_name,
                'Department' => $request->Department ? $request->Department : ''
            ]);

            if ($org_head) {

                $rows = EmployeeInformation::select('LevelID as row')
                    ->where('eRem', '=', 'Active')
                    ->where('Division', '=', $request->Branches)
                    ->distinct('LevelID');

                if ($request->Branches == 'Eternal Gardens - Head Office') {
                    $rows->where('Department', '=', $request->Department);
                }

                $row_data = $rows->orderBy('LevelID', 'asc')
                    ->get();

                foreach ($row_data as $value) {

                    $data_to_save = (array) [
                        'head_uid' => $org_head->head_uid,
                        'row' => $value['row'],
                        'title' => $this->rowTitle($value['row'])
                    ];

                    OrgChartRow::create($data_to_save);
                }
                //set
                $employee_data = EmployeeInformation::selectRaw(
                    "tEmployee.EmpID as employee_id,
                    tLBT_Users.Supervisor as col,
                    tEmployee.LevelID as row"
                )
                    ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
                    ->where('tEmployee.eRem', '=', 'Active')
                    ->where('tEmployee.Division', '=', $request->Branches);

                if ($request->Branches == 'Eternal Gardens - Head Office') {
                    $employee_data->where('tEmployee.Department', '=', $request->Department);
                }

                $employees = $employee_data->get();

                foreach ($employees as $value) {

                    $data_to_save = (array) [
                        'head_uid' => $org_head->head_uid,
                        'row' => $value['row'],
                        'col' => $value['col'],
                        'employee_id' => $value['employee_id'],
                    ];

                    OrgChartCol::create($data_to_save);
                }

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

    public function update(Request $request, $head_uid)
    {
        date_default_timezone_set("Asia/Singapore");
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [
            'head_uid' => $head_uid,
        ];

        try {

            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'UPDATING OF ORG CHART ID - ' . $head_uid,
                'UserID' => $request->UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            $head = OrgChartHead::find($head_uid);

            $head->update([
                'division' => $request->Branches,
                'org_name' => $request->Branches . ' - ' . $request->Department,
                'Department' => $request->Department,
            ]);

            if ($head) {
                //delete
                OrgChartCol::where('head_uid', $head_uid)
                    ->delete();

                OrgChartRow::where('head_uid', $head_uid)
                    ->delete();

                //delete before re-inserting
                foreach ($request->rows as $row) {
                    OrgChartRow::create(
                        [
                            'head_uid' => $head_uid,
                            'row' => $row->row,
                            'title' => $row->title,
                        ]
                    );

                    foreach ($row->employees as $employee) {
                        OrgChartCol::create([
                            'head_uid' => $head_uid,
                            'row' => $row->row,
                            'col' => 'no_col_yet',
                            'employee_id' => $employee,
                        ]);
                    }
                }
            }

            DB::commit();
            return response()->json(['message' => 'You have successfully edited the organizational chart!']);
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
        $chart_data = OrgChartHead::select('head_uid')
            ->where('Department', '=', $data->Department)
            ->where('division', '=', $data->Branches)
            ->where('head_uid', '!=', $data->head_uid)
            ->get();

        return count($chart_data) > 0 ? true : false;
    }

    public function setOrganizationalData(Request $request)
    {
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
            tLBT_Users.Supervisor as col,
            tEmployee.LevelID as row,
            tEmployee.img_src,
            (SELECT img_src from tEmployee where EmpID = tLBT_Users.Supervisor) as img_visor"
        )
            ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where('tEmployee.Division', '=', $division);

        if ($department) {
            $employee_data->where('tEmployee.Department', '=', $department);
        }

        $employees = $employee_data->orderBy('tEmployee.Wname', 'asc')
            ->get();

        if (count($employees) == 0 || count($row_data) == 0) {
            return response()->json(['message' => 'No employees found for this ' . ($department ? 'department' : 'branch') . ', please try again!'], 400);
        }

        return response()->json(['rows' => $row_data, 'cols' => $employees]);
    }

    public function printOrganizationalChart($brcode)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $head = OrgChartHead::where('head_uid', '=', $brcode)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'No Data Found, Failed to Print!'], 400);
        }

        $division = trim($head?->division);
        $department = trim($head?->Department);

        //get unique rows available
        $rows = EmployeeInformation::select('LevelID as row')
            ->where('eRem', '=', 'Active')
            ->where('Division', '=', $division)
            ->distinct('LevelID');

        if ($division == 'Eternal Gardens - Head Office') {
            $rows->where('Department', '=', $department);
        }

        $row_data = $rows->orderBy('LevelID', 'asc')
            ->get();

        foreach ($row_data as &$value) {

            $Level = $value->row;
            $value->level = $Level;

            $employees = EmployeeInformation::select(
                "Supervisor",
                DB::raw("(SELECT img_src from tEmployee where EmpID = tLBT_Users.Supervisor) as img_visor")
            )
                ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
                ->where('LevelID', '=', $Level)
                ->where('eRem', '=', 'Active')
                ->where('Division', '=', $division);

            if ($division == 'Eternal Gardens - Head Office') {
                $employees->where('Department', '=', $department);
            }

            $ee_data = $employees->distinct('Supervisor')
                ->get();

            if ($Level == 1) {
                foreach ($ee_data as &$ee) {
                    $image = EmployeeInformation::select('img_src')
                        ->where('EmpID', '=', 5)
                        ->first();
                    $ee->img_visor = $image->img_src;
                }
            }

            $value->row = $ee_data;

            foreach ($value->row as &$employees_under) {
                $under = EmployeeInformation::select(
                    DB::raw("RTRIM(CONCAT(Lname, ', ', Fname, ' ', LEFT(Mname,1), '.')) as name"),
                    DB::raw("RTRIM(tEmployee.Positn) as position"),
                    "img_src",
                )
                    ->leftJoin('tLBT_Users', 'tLBT_Users.EmpId', '=', 'tEmployee.EmpID')
                    ->where('tLBT_Users.Supervisor', '=', $employees_under->Supervisor)
                    ->where('LevelID', '=', $Level)
                    ->where('eRem', '=', 'Active')
                    ->where('Division', '=', $division);

                if ($division == 'Eternal Gardens - Head Office') {
                    $under->where('Department', '=', $department);
                }

                $employees_under->under = $under->get();
            }
        }

        $pdf = Pdf::loadView('OrgChart.print-org-chart', ['head' => $head, 'rows' => $row_data])->setPaper('letter', 'landscape');
        return $pdf->stream('Organizational_Chart_' . $brcode . '_pdf');
    }
}
