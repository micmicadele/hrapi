<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LBUsers;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\LeaveHistory;
use App\Models\Other\HistoryTracker;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\tEmployee;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HelpersCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function quarterDateRangeHandler($pay_year, $quarter)
    {
        //define post data
        $pay_year = (int) $pay_year;

        $dates = (object)
        [
            'start_period' => '',
            'end_period' => '',
        ];

        switch ($quarter) {
            case 1: // First quarter (January to March)
                $dates->start_period = date('Y-m-d', strtotime('January 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('March 31 ' . $pay_year));
                break;
            case 2: // Second quarter (April to June)
                $dates->start_period = date('Y-m-d', strtotime('April 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('June 30 ' . $pay_year));
                break;
            case 3: // Third quarter (July to September)
                $dates->start_period = date('Y-m-d', strtotime('July 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('September 30 ' . $pay_year));
                break;
            case 4: // Fourth quarter (October to December)
                $dates->start_period = date('Y-m-d', strtotime('October 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('December 31 ' . $pay_year));
                break;
            default:
                return response()->json(['message' => 'Invalid Quarter']);
        }
        //return object
        return $dates;
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;

        //date range (start and end) on chosen month
        $start_period = date('Y-m-01', strtotime($pay_year . '-' . $pay_month . '-' . '01'));
        $end_period =  date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function getImageSource(string $employee_id)
    {
        $server = 'http://172.28.1.2';
        $supportedExtensions = ['.png', '.jpg', '.jpeg'];
        $hasImage = false;
        $type = '';

        foreach ($supportedExtensions as $extension) {
            $imgsrc = $server . '/Photo/' . $employee_id . $extension;
            if (file_exists($imgsrc)) {
                $hasImage = true;
                $type = $extension;
                break;
            }
        }

        return [
            'source' => $hasImage ? $imgsrc : null,
            'has_image' => $hasImage,
            'type' => $type
        ];
    }

    public function getInfoBetweenDate($date1, $date2)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        $diff = $d2->diff($d1);

        return $diff;
    }

    public function saveTransactionHistory(object $data)
    {

        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => $data->program_name,
            'action_type' => $data->action_type,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $data->UserID,
            // 'employee' => !is_null($data?->employee) ? $data?->employee : null,
        ]);
    }

    public function getApproverData(string $EmpID)
    {
        $approvers = LBUsers::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
            ->where('EmpId', $EmpID)
            ->first();

        $data = [
            $approvers?->Supervisor => $approvers?->Supervisor,
            $approvers->Supervisor => $approvers?->Manager,
            $approvers?->Manager => $approvers?->Executive1,
            $approvers?->Executive1 => $approvers?->Executive2,
            $approvers?->Executive3 => 0,
        ];

        foreach ($data as $key => $value) {
            // Check if the value is 0, and if so, replace it with the next level approver
            if ($value === 0 && isset($data[$key])) {
                $data[$key] = $data[$data[$key]];
            }
        }

        return ['Approver' => $data, 'User_Data' => $approvers];
    }

    public function getEmployeeDetails($EmpID)
    {
        $data = tEmployee::select(
            'EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            'Positn',
            'Division',
        )
            ->where('EmpID', $EmpID)
            ->first();

        return $data;
    }

    public function loadLeaveLedger()
    {
        $data = EmployeeInformation::select(
            'a.EmpID',
            'b.vlearned',
            DB::raw("(coalesce(b.vlearned,0) -  coalesce((SELECT SUM(c.vacation_leave) from tSummOfAttendance as c where c.pyear = '2024' and c.pmonth not in  ('January') and c.empid = a.empid),0)) as vl_balance"),
            DB::raw("coalesce((SELECT SUM(c.vacation_leave) from tSummOfAttendance as c where c.pyear = '2024' and c.pmonth not in  ('January') and c.empid = a.empid),0) as vl_used"),
            'b.slearned',
            DB::raw("(coalesce(b.slearned,0) -  coalesce((SELECT SUM(c.sick_leave) from tSummOfAttendance as c where c.pyear = '2024' and c.pmonth not in  ('January') and c.empid = a.empid),0)) as sl_balance"),
            DB::raw("coalesce((SELECT SUM(c.sick_leave) from tSummOfAttendance as c where c.pyear = '2024' and c.pmonth not in  ('January') and c.empid = a.empid),0) as sl_used"),
        )->from('tEmployee as a')
            ->leftJoin('hr_tbl_leavehist as b', 'a.EmpID', '=', 'b.empid')
            ->where('b.nyear', 2024)
            ->orderBy('a.EmpID')
            ->get();

        $counter = 0;

        foreach ($data as $val) {
            $empid = $val['EmpID'];

            $vl_balance = floatval($val['vl_balance']);
            $sl_balance = floatval($val['sl_balance']);

            $vl_used = floatval($val['vl_used']);
            $sl_used = floatval($val['sl_used']);

            LeaveHistory::where('empid', '=', $empid)
                ->where('nyear', '=', 2024)
                ->update([
                    'slbalance' => $sl_balance,
                    'vlbalance' => $vl_balance,
                    'vlused' => $vl_used,
                    'slused' => $sl_used,
                    'remarks' => date('F d, Y') . ' - CREDITS LOADED BY MIS (WITH AUTHORIZATION FROM HR)'
                ]);

            $counter += 1;
        }

        return response()->json(['message' => 'Leave Credits has been updated! ' . $counter]);
    }

    public function fixDtrFinalCol()
    {
        $data = TDTRBranch::select('empid', 'trdate', 'el')
            ->whereBetween('trdate', ['2024-08-01', '2024-08-31'])
            ->where('el', '>', 0)
            ->get();

        foreach ($data as $value) {
            $data_to_update = (array) [
                'el' => floatval($value->el),
            ];

            DTRFinal::where('trdate', $value->trdate)
                ->where('empid', '=', $value->empid)
                ->update($data_to_update);
        }

        return response()->json(['message' => 'EL has been updated! ']);
    }
}
