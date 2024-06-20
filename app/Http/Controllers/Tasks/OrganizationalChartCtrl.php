<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Tasks\OrgChart\OrgChartCol;
use App\Models\Tasks\OrgChart\OrgChartHead;
use App\Models\Tasks\OrgChart\OrgChartRow;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrganizationalChartCtrl extends Controller
{
    protected $rules = [];

    protected $messages = [];
    //
    public function index()
    {
        $data = OrgChartHead::orderBy('Division')
            ->get();

        return response()->json($data);
    }

    public function getJobDescription($employee_id)
    {
        $head = EvaluatorHead::select('tEvaluatorhead.HeadID', DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(LEFT(Mname,1)), '. ', RTRIM(Lname)) as Wname"), 'tEmployee.Positn', 'tEmployee.LevelID')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEvaluatorhead.EmpID')
            ->where('tEvaluatorhead.EmpID', '=', $employee_id)
            ->orderBy('tEvaluatorhead.HeadID', 'desc')
            ->first();

        if (!empty($head)) {
            $jd = EvaluatorBody::select('attribute', 'uid')
                ->where('headuid', '=', $head->HeadID)
                ->where('empid', '=', $employee_id)
                ->orderBy('uid', 'asc')
                ->get();

            return response()->json(['jd' => $jd, 'ee_details' => $head]);
        }

        return response()->json(['messsage' => 'No data.'], 400);
    }

    public function getOrganizationData($head_uid)
    {
        $head = OrgChartHead::where('head_uid', '=', $head_uid)
            ->first();

        if (!empty($head)) {
            $rows = OrgChartRow::where('head_uid', '=', $head_uid)
                ->orderBy('id', 'asc')
                ->get();

            $cols = OrgChartCol::select('row', 'col', 'table_org_chart_cols.employee_id as empid', 'Positn as position', DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(LEFT(Mname,1)), '. ', RTRIM(Lname)) as name"))
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'table_org_chart_cols.employee_id')
                ->where('head_uid', '=', $head_uid)
                ->orderBy('id', 'asc')
                ->get();

            $head['rows'] = $rows;
            $head['cols'] = $cols;

            return response()->json($head);
        }

        return response()->json(['messsage' => 'No data.'], 400);
    }

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Singapore");
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [

            'head_uid' => 0,
        ];

        try {

            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'ENTRY OF ORG CHART',
                'UserID' => $request->UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            $head = OrgChartHead::create([
                'division' => $request->Branches,
                'org_name' => $request->Branches . ' - ' . $request->Department,
                'Department' => $request->Department,
            ]);

            if ($head) {
                foreach ($request->rows as $row) {
                    OrgChartRow::create(
                        [
                            'head_uid' => $head->head_uid,
                            'row' => $row['row'],
                            'title' => $row['title'],
                        ]
                    );

                    foreach ($row['employees'] as $employee) {

                        if (!empty($employee['Employee'])) {
                            OrgChartCol::create([
                                'head_uid' => $head->head_uid,
                                'row' => $row['row'],
                                'col' => 'no_col_yet',
                                'employee_id' => $employee['Employee'],
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            return response()->json(['message' => 'You have successfully profiled an Organization!']);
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
            ->where('division', '=', $data->division)
            ->where('head_uid', '!=', $data->head_uid)
            ->get();

        return count($chart_data) > 0 ? true : false;
    }
}
