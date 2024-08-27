<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\LBUsers;
use App\Models\Libraries\LeaveHist;
use App\Models\Libraries\LeaveHistory;
use App\Models\Other\HistoryTracker;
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

    public function updateLeaveBalance()
    {

        $data = $this->correctLeaveBalance();

        foreach ($data as $value) {
            $EMPID = $value['EMPID'];
            $VLEARNED = floatval($value['VL']);
            $SLEARNED = floatval($value['SL']);

            LeaveHistory::where('empid', '=', $EMPID)
                ->where('nyear', '=', 2024)
                ->update([
                    'vlearned' => $VLEARNED,
                    'slearned' => $SLEARNED,
                ]);
        }

        return response()->json(['message' => 'Leave Credits has been updated! ']);
    }

    public function correctLeaveBalance()
    {
        return [
            [
                "EMPID" => "815",
                "VL" => "13",
                "SL" => "18"
            ],
            [
                "EMPID" => "1489",
                "VL" => "2.98",
                "SL" => "2.98"
            ],
            [
                "EMPID" => "1310",
                "VL" => "11.65",
                "SL" => "10.65"
            ],
            [
                "EMPID" => "868",
                "VL" => "14",
                "SL" => "24"
            ],
            [
                "EMPID" => "857",
                "VL" => "13.5",
                "SL" => "24"
            ],
            [
                "EMPID" => "125",
                "VL" => "15",
                "SL" => "11.5"
            ],
            [
                "EMPID" => "836",
                "VL" => "15",
                "SL" => "34"
            ],
            [
                "EMPID" => "1329",
                "VL" => "12.76",
                "SL" => "19.76"
            ],
            [
                "EMPID" => "889",
                "VL" => "12.5",
                "SL" => "31"
            ],
            [
                "EMPID" => "1437",
                "VL" => "7.86",
                "SL" => "7.86"
            ],
            [
                "EMPID" => "1128",
                "VL" => "14",
                "SL" => "43"
            ],
            [
                "EMPID" => "1395",
                "VL" => "11.29",
                "SL" => "11.29"
            ],
            [
                "EMPID" => "1305",
                "VL" => "14",
                "SL" => "19.56"
            ],
            [
                "EMPID" => "841",
                "VL" => "14",
                "SL" => "41.5"
            ],
            [
                "EMPID" => "784",
                "VL" => "12",
                "SL" => "43.5"
            ],
            [
                "EMPID" => "839",
                "VL" => "14",
                "SL" => "31.5"
            ],
            [
                "EMPID" => "986",
                "VL" => "16.5",
                "SL" => "29.5"
            ],
            [
                "EMPID" => "798",
                "VL" => "13",
                "SL" => "45"
            ],
            [
                "EMPID" => "584",
                "VL" => "19",
                "SL" => "45"
            ],
            [
                "EMPID" => "64",
                "VL" => "17",
                "SL" => "29"
            ],
            [
                "EMPID" => "1464",
                "VL" => "5.36",
                "SL" => "5.36"
            ],
            [
                "EMPID" => "1494",
                "VL" => "2.94",
                "SL" => "2.94"
            ],
            [
                "EMPID" => "700",
                "VL" => "18.5",
                "SL" => "15"
            ],
            [
                "EMPID" => "1164",
                "VL" => "14.5",
                "SL" => "15.5"
            ],
            [
                "EMPID" => "1342",
                "VL" => "21.21",
                "SL" => "18.71"
            ],
            [
                "EMPID" => "228",
                "VL" => "12",
                "SL" => "16"
            ],
            [
                "EMPID" => "1415",
                "VL" => "9.92",
                "SL" => "9.92"
            ],
            [
                "EMPID" => "1030",
                "VL" => "10",
                "SL" => "16.5"
            ],
            [
                "EMPID" => "1444",
                "VL" => "7.46",
                "SL" => "7.46"
            ],
            [
                "EMPID" => "1406",
                "VL" => "10.4",
                "SL" => "10.4"
            ],
            [
                "EMPID" => "1470",
                "VL" => "4.04",
                "SL" => "4.04"
            ],
            [
                "EMPID" => "1410",
                "VL" => "10.42",
                "SL" => "10.42"
            ],
            [
                "EMPID" => "1084",
                "VL" => "36",
                "SL" => "38"
            ],
            [
                "EMPID" => "896",
                "VL" => "18.5",
                "SL" => "22"
            ],
            [
                "EMPID" => "1368",
                "VL" => "14.64",
                "SL" => "14.64"
            ],
            [
                "EMPID" => "1507",
                "VL" => "0.52",
                "SL" => "0.52"
            ],
            [
                "EMPID" => "899",
                "VL" => "21",
                "SL" => "45"
            ],
            [
                "EMPID" => "1130",
                "VL" => "12",
                "SL" => "20.5"
            ],
            [
                "EMPID" => "923",
                "VL" => "13",
                "SL" => "21"
            ],
            [
                "EMPID" => "898",
                "VL" => "20",
                "SL" => "27.5"
            ],
            [
                "EMPID" => "1340",
                "VL" => "18.21",
                "SL" => "16.71"
            ],
            [
                "EMPID" => "1110",
                "VL" => "12",
                "SL" => "15"
            ],
            [
                "EMPID" => "1169",
                "VL" => "19.5",
                "SL" => "14.5"
            ],
            [
                "EMPID" => "1339",
                "VL" => "14",
                "SL" => "16.71"
            ],
            [
                "EMPID" => "897",
                "VL" => "17",
                "SL" => "14.5"
            ],
            [
                "EMPID" => "1037",
                "VL" => "18.5",
                "SL" => "25.5"
            ],
            [
                "EMPID" => "1392",
                "VL" => "12.38",
                "SL" => "12.38"
            ],
            [
                "EMPID" => "548",
                "VL" => "15",
                "SL" => "26"
            ],
            [
                "EMPID" => "1389",
                "VL" => "12.46",
                "SL" => "12.46"
            ],
            [
                "EMPID" => "1245",
                "VL" => "14",
                "SL" => "30"
            ],
            [
                "EMPID" => "1220",
                "VL" => "11.5",
                "SL" => "22.5"
            ],
            [
                "EMPID" => "1383",
                "VL" => "12.86",
                "SL" => "12.86"
            ],
            [
                "EMPID" => "586",
                "VL" => "12",
                "SL" => "45"
            ],
            [
                "EMPID" => "1124",
                "VL" => "22.5",
                "SL" => "19"
            ],
            [
                "EMPID" => "1005",
                "VL" => "16.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "445",
                "VL" => "16",
                "SL" => "39"
            ],
            [
                "EMPID" => "1303",
                "VL" => "19.34",
                "SL" => "21.34"
            ],
            [
                "EMPID" => "775",
                "VL" => "17",
                "SL" => "38"
            ],
            [
                "EMPID" => "988",
                "VL" => "12",
                "SL" => "11"
            ],
            [
                "EMPID" => "543",
                "VL" => "15.5",
                "SL" => "16.5"
            ],
            [
                "EMPID" => "1151",
                "VL" => "14",
                "SL" => "28.5"
            ],
            [
                "EMPID" => "1386",
                "VL" => "12.7",
                "SL" => "12.7"
            ],
            [
                "EMPID" => "996",
                "VL" => "15",
                "SL" => "9.5"
            ],
            [
                "EMPID" => "62",
                "VL" => "15",
                "SL" => "38"
            ],
            [
                "EMPID" => "92",
                "VL" => "19",
                "SL" => "45"
            ],
            [
                "EMPID" => "603",
                "VL" => "13",
                "SL" => "45"
            ],
            [
                "EMPID" => "1396",
                "VL" => "6.81",
                "SL" => "6.81"
            ],
            [
                "EMPID" => "428",
                "VL" => "14",
                "SL" => "44"
            ],
            [
                "EMPID" => "109",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "461",
                "VL" => "13",
                "SL" => "17"
            ],
            [
                "EMPID" => "903",
                "VL" => "10",
                "SL" => "24.5"
            ],
            [
                "EMPID" => "1163",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "464",
                "VL" => "13",
                "SL" => "18"
            ],
            [
                "EMPID" => "1133",
                "VL" => "0",
                "SL" => "45"
            ],
            [
                "EMPID" => "1451",
                "VL" => "11.21",
                "SL" => "11.21"
            ],
            [
                "EMPID" => "600",
                "VL" => "15",
                "SL" => "40"
            ],
            [
                "EMPID" => "1457",
                "VL" => "5.89",
                "SL" => "5.89"
            ],
            [
                "EMPID" => "442",
                "VL" => "11",
                "SL" => "45"
            ],
            [
                "EMPID" => "1149",
                "VL" => "12",
                "SL" => "37.5"
            ],
            [
                "EMPID" => "1270",
                "VL" => "17.64",
                "SL" => "21.14"
            ],
            [
                "EMPID" => "405",
                "VL" => "17",
                "SL" => "35.5"
            ],
            [
                "EMPID" => "956",
                "VL" => "16",
                "SL" => "44.5"
            ],
            [
                "EMPID" => "47",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "332",
                "VL" => "17",
                "SL" => "30"
            ],
            [
                "EMPID" => "168",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "318",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "768",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "338",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "457",
                "VL" => "11.5",
                "SL" => "38"
            ],
            [
                "EMPID" => "458",
                "VL" => "14",
                "SL" => "26"
            ],
            [
                "EMPID" => "441",
                "VL" => "12.5",
                "SL" => "13.5"
            ],
            [
                "EMPID" => "1294",
                "VL" => "11.07",
                "SL" => "17.57"
            ],
            [
                "EMPID" => "1346",
                "VL" => "17.47",
                "SL" => "8.47"
            ],
            [
                "EMPID" => "819",
                "VL" => "14",
                "SL" => "9.5"
            ],
            [
                "EMPID" => "1364",
                "VL" => "13",
                "SL" => "15.01"
            ],
            [
                "EMPID" => "971",
                "VL" => "14",
                "SL" => "42"
            ],
            [
                "EMPID" => "1475",
                "VL" => "3.79",
                "SL" => "3.79"
            ],
            [
                "EMPID" => "229",
                "VL" => "10",
                "SL" => "12"
            ],
            [
                "EMPID" => "460",
                "VL" => "18.5",
                "SL" => "28"
            ],
            [
                "EMPID" => "958",
                "VL" => "11",
                "SL" => "30"
            ],
            [
                "EMPID" => "265",
                "VL" => "13",
                "SL" => "14.5"
            ],
            [
                "EMPID" => "187",
                "VL" => "14.5",
                "SL" => "32"
            ],
            [
                "EMPID" => "222",
                "VL" => "12",
                "SL" => "42.5"
            ],
            [
                "EMPID" => "369",
                "VL" => "16.5",
                "SL" => "41.5"
            ],
            [
                "EMPID" => "1061",
                "VL" => "14.5",
                "SL" => "17"
            ],
            [
                "EMPID" => "246",
                "VL" => "19",
                "SL" => "45"
            ],
            [
                "EMPID" => "431",
                "VL" => "12.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "963",
                "VL" => "18.5",
                "SL" => "22"
            ],
            [
                "EMPID" => "1006",
                "VL" => "17",
                "SL" => "36"
            ],
            [
                "EMPID" => "1409",
                "VL" => "10.44",
                "SL" => "10.44"
            ],
            [
                "EMPID" => "1384",
                "VL" => "12.82",
                "SL" => "12.82"
            ],
            [
                "EMPID" => "1090",
                "VL" => "17",
                "SL" => "12"
            ],
            [
                "EMPID" => "769",
                "VL" => "12",
                "SL" => "13"
            ],
            [
                "EMPID" => "1249",
                "VL" => "14",
                "SL" => "3.02"
            ],
            [
                "EMPID" => "499",
                "VL" => "4",
                "SL" => "28"
            ],
            [
                "EMPID" => "1316",
                "VL" => "19.67",
                "SL" => "20.17"
            ],
            [
                "EMPID" => "1221",
                "VL" => "14.5",
                "SL" => "29.5"
            ],
            [
                "EMPID" => "1212",
                "VL" => "12",
                "SL" => "25.5"
            ],
            [
                "EMPID" => "1029",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "614",
                "VL" => "15.5",
                "SL" => "11.5"
            ],
            [
                "EMPID" => "1089",
                "VL" => "9.5",
                "SL" => "13"
            ],
            [
                "EMPID" => "1385",
                "VL" => "12.82",
                "SL" => "12.82"
            ],
            [
                "EMPID" => "1067",
                "VL" => "12",
                "SL" => "38.5"
            ],
            [
                "EMPID" => "470",
                "VL" => "18.5",
                "SL" => "13.5"
            ],
            [
                "EMPID" => "1468",
                "VL" => "4.52",
                "SL" => "4.52"
            ],
            [
                "EMPID" => "636",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "640",
                "VL" => "10",
                "SL" => "8"
            ],
            [
                "EMPID" => "652",
                "VL" => "14",
                "SL" => "22.5"
            ],
            [
                "EMPID" => "982",
                "VL" => "13.5",
                "SL" => "10.5"
            ],
            [
                "EMPID" => "635",
                "VL" => "15",
                "SL" => "32"
            ],
            [
                "EMPID" => "654",
                "VL" => "17.5",
                "SL" => "14.5"
            ],
            [
                "EMPID" => "1440",
                "VL" => "7.86",
                "SL" => "7.86"
            ],
            [
                "EMPID" => "997",
                "VL" => "14.5",
                "SL" => "13.5"
            ],
            [
                "EMPID" => "707",
                "VL" => "13",
                "SL" => "7"
            ],
            [
                "EMPID" => "1266",
                "VL" => "12",
                "SL" => "12.72"
            ],
            [
                "EMPID" => "793",
                "VL" => "18.5",
                "SL" => "19.5"
            ],
            [
                "EMPID" => "1441",
                "VL" => "7.78",
                "SL" => "7.78"
            ],
            [
                "EMPID" => "653",
                "VL" => "21",
                "SL" => "19"
            ],
            [
                "EMPID" => "1349",
                "VL" => "14",
                "SL" => "15.35"
            ],
            [
                "EMPID" => "138",
                "VL" => "20",
                "SL" => "45"
            ],
            [
                "EMPID" => "376",
                "VL" => "13",
                "SL" => "10"
            ],
            [
                "EMPID" => "1355",
                "VL" => "15",
                "SL" => "15.24"
            ],
            [
                "EMPID" => "1116",
                "VL" => "15",
                "SL" => "13"
            ],
            [
                "EMPID" => "520",
                "VL" => "15",
                "SL" => "33.5"
            ],
            [
                "EMPID" => "701",
                "VL" => "14",
                "SL" => "29"
            ],
            [
                "EMPID" => "1345",
                "VL" => "12",
                "SL" => "18.55"
            ],
            [
                "EMPID" => "1356",
                "VL" => "17.74",
                "SL" => "17.74"
            ],
            [
                "EMPID" => "65",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "1015",
                "VL" => "15",
                "SL" => "39"
            ],
            [
                "EMPID" => "1077",
                "VL" => "16.5",
                "SL" => "31"
            ],
            [
                "EMPID" => "1073",
                "VL" => "16.5",
                "SL" => "22.5"
            ],
            [
                "EMPID" => "622",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "453",
                "VL" => "15.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "1354",
                "VL" => "15",
                "SL" => "17.02"
            ],
            [
                "EMPID" => "516",
                "VL" => "14",
                "SL" => "12"
            ],
            [
                "EMPID" => "1419",
                "VL" => "9.27",
                "SL" => "9.27"
            ],
            [
                "EMPID" => "1205",
                "VL" => "15.5",
                "SL" => "26.5"
            ],
            [
                "EMPID" => "518",
                "VL" => "16.5",
                "SL" => "13"
            ],
            [
                "EMPID" => "517",
                "VL" => "13",
                "SL" => "14"
            ],
            [
                "EMPID" => "1426",
                "VL" => "8.67",
                "SL" => "8.67"
            ],
            [
                "EMPID" => "363",
                "VL" => "13.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "844",
                "VL" => "12.5",
                "SL" => "12.5"
            ],
            [
                "EMPID" => "192",
                "VL" => "16",
                "SL" => "45"
            ],
            [
                "EMPID" => "1129",
                "VL" => "13.5",
                "SL" => "20.5"
            ],
            [
                "EMPID" => "66",
                "VL" => "11.5",
                "SL" => "37"
            ],
            [
                "EMPID" => "174",
                "VL" => "14",
                "SL" => "44"
            ],
            [
                "EMPID" => "1141",
                "VL" => "14",
                "SL" => "27"
            ],
            [
                "EMPID" => "43",
                "VL" => "15",
                "SL" => "44"
            ],
            [
                "EMPID" => "1256",
                "VL" => "14",
                "SL" => "19.03"
            ],
            [
                "EMPID" => "1398",
                "VL" => "10.69",
                "SL" => "10.69"
            ],
            [
                "EMPID" => "73",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "992",
                "VL" => "15.5",
                "SL" => "9.5"
            ],
            [
                "EMPID" => "129",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "277",
                "VL" => "19",
                "SL" => "44"
            ],
            [
                "EMPID" => "593",
                "VL" => "9.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "83",
                "VL" => "15",
                "SL" => "44"
            ],
            [
                "EMPID" => "161",
                "VL" => "12",
                "SL" => "15"
            ],
            [
                "EMPID" => "44",
                "VL" => "14",
                "SL" => "14"
            ],
            [
                "EMPID" => "124",
                "VL" => "17.5",
                "SL" => "44"
            ],
            [
                "EMPID" => "48",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "135",
                "VL" => "16.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "1323",
                "VL" => "16.75",
                "SL" => "16.06"
            ],
            [
                "EMPID" => "502",
                "VL" => "10",
                "SL" => "13"
            ],
            [
                "EMPID" => "748",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "1278",
                "VL" => "15",
                "SL" => "26.09"
            ],
            [
                "EMPID" => "1491",
                "VL" => "2.9",
                "SL" => "2.9"
            ],
            [
                "EMPID" => "105",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "90",
                "VL" => "12.5",
                "SL" => "13.5"
            ],
            [
                "EMPID" => "1181",
                "VL" => "14.5",
                "SL" => "15"
            ],
            [
                "EMPID" => "1295",
                "VL" => "9.5",
                "SL" => "12.51"
            ],
            [
                "EMPID" => "381",
                "VL" => "13",
                "SL" => "13"
            ],
            [
                "EMPID" => "114",
                "VL" => "9.5",
                "SL" => "29"
            ],
            [
                "EMPID" => "1438",
                "VL" => "7.86",
                "SL" => "7.86"
            ],
            [
                "EMPID" => "1404",
                "VL" => "10.52",
                "SL" => "10.52"
            ],
            [
                "EMPID" => "284",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "386",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "329",
                "VL" => "15",
                "SL" => "29"
            ],
            [
                "EMPID" => "1321",
                "VL" => "15.65",
                "SL" => "11.65"
            ],
            [
                "EMPID" => "299",
                "VL" => "19.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "960",
                "VL" => "14",
                "SL" => "17"
            ],
            [
                "EMPID" => "89",
                "VL" => "14",
                "SL" => "39"
            ],
            [
                "EMPID" => "1002",
                "VL" => "12",
                "SL" => "42.5"
            ],
            [
                "EMPID" => "112",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "248",
                "VL" => "18",
                "SL" => "10"
            ],
            [
                "EMPID" => "938",
                "VL" => "16",
                "SL" => "25"
            ],
            [
                "EMPID" => "1352",
                "VL" => "13",
                "SL" => "10.06"
            ],
            [
                "EMPID" => "907",
                "VL" => "15",
                "SL" => "42"
            ],
            [
                "EMPID" => "325",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "1359",
                "VL" => "14",
                "SL" => "15.06"
            ],
            [
                "EMPID" => "1365",
                "VL" => "15",
                "SL" => "14.73"
            ],
            [
                "EMPID" => "1257",
                "VL" => "19.43",
                "SL" => "18.93"
            ],
            [
                "EMPID" => "1291",
                "VL" => "14",
                "SL" => "13.31"
            ],
            [
                "EMPID" => "55",
                "VL" => "15",
                "SL" => "29.5"
            ],
            [
                "EMPID" => "186",
                "VL" => "15",
                "SL" => "44"
            ],
            [
                "EMPID" => "1472",
                "VL" => "3.75",
                "SL" => "3.75"
            ],
            [
                "EMPID" => "179",
                "VL" => "15",
                "SL" => "32.5"
            ],
            [
                "EMPID" => "372",
                "VL" => "12.5",
                "SL" => "12.5"
            ],
            [
                "EMPID" => "1230",
                "VL" => "17",
                "SL" => "20"
            ],
            [
                "EMPID" => "180",
                "VL" => "12",
                "SL" => "45"
            ],
            [
                "EMPID" => "305",
                "VL" => "15",
                "SL" => "11.5"
            ],
            [
                "EMPID" => "1056",
                "VL" => "13",
                "SL" => "45"
            ],
            [
                "EMPID" => "1255",
                "VL" => "11.31",
                "SL" => "24.31"
            ],
            [
                "EMPID" => "1476",
                "VL" => "3.87",
                "SL" => "3.87"
            ],
            [
                "EMPID" => "278",
                "VL" => "15",
                "SL" => "45"
            ],
            [
                "EMPID" => "1024",
                "VL" => "11.5",
                "SL" => "34"
            ],
            [
                "EMPID" => "1207",
                "VL" => "12",
                "SL" => "20"
            ],
            [
                "EMPID" => "353",
                "VL" => "13.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "378",
                "VL" => "6",
                "SL" => "22.5"
            ],
            [
                "EMPID" => "794",
                "VL" => "18",
                "SL" => "25.5"
            ],
            [
                "EMPID" => "1019",
                "VL" => "18",
                "SL" => "26.5"
            ],
            [
                "EMPID" => "759",
                "VL" => "9.5",
                "SL" => "35.5"
            ],
            [
                "EMPID" => "802",
                "VL" => "8.5",
                "SL" => "26"
            ],
            [
                "EMPID" => "1290",
                "VL" => "2.3",
                "SL" => "23.8"
            ],
            [
                "EMPID" => "1065",
                "VL" => "11.5",
                "SL" => "45"
            ],
            [
                "EMPID" => "1376",
                "VL" => "9.68",
                "SL" => "9.68"
            ],
            [
                "EMPID" => "26",
                "VL" => "5.5",
                "SL" => "14.5"
            ],
            [
                "EMPID" => "1413",
                "VL" => "13.75",
                "SL" => "13.75"
            ],
            [
                "EMPID" => "1442",
                "VL" => "3.59",
                "SL" => "3.59"
            ],
            [
                "EMPID" => "1159",
                "VL" => "18.5",
                "SL" => "15"
            ],
            [
                "EMPID" => "1478",
                "VL" => "7.78",
                "SL" => "7.78"
            ],
            [
                "EMPID" => "554",
                "VL" => "19.5",
                "SL" => "23"
            ],
            [
                "EMPID" => "183",
                "VL" => "14",
                "SL" => "45"
            ],
            [
                "EMPID" => "1373",
                "VL" => "8.19",
                "SL" => "8.19"
            ],
            [
                "EMPID" => "1430",
                "VL" => "7.62",
                "SL" => "7.62"
            ],
            [
                "EMPID" => "821",
                "VL" => "18",
                "SL" => "14"
            ],
            [
                "EMPID" => "954",
                "VL" => "12.5",
                "SL" => "7.5"
            ],
            [
                "EMPID" => "1333",
                "VL" => "15.48",
                "SL" => "15.98"
            ],
            [
                "EMPID" => "1467",
                "VL" => "4.35",
                "SL" => "4.35"
            ],
            [
                "EMPID" => "1304",
                "VL" => "15.72",
                "SL" => "20.22"
            ],
            [
                "EMPID" => "1502",
                "VL" => "1.94",
                "SL" => "1.94"
            ],
            [
                "EMPID" => "1074",
                "VL" => "12",
                "SL" => "25"
            ],
            [
                "EMPID" => "1331",
                "VL" => "14",
                "SL" => "20.71"
            ],
            [
                "EMPID" => "1306",
                "VL" => "12.56",
                "SL" => "21.56"
            ],
            [
                "EMPID" => "1374",
                "VL" => "13.99",
                "SL" => "13.99"
            ],
            [
                "EMPID" => "1317",
                "VL" => "14.67",
                "SL" => "20.17"
            ],
            [
                "EMPID" => "1335",
                "VL" => "14",
                "SL" => "21.21"
            ],
            [
                "EMPID" => "1350",
                "VL" => "15",
                "SL" => "15.35"
            ],
            [
                "EMPID" => "702",
                "VL" => "15",
                "SL" => "40"
            ],
            [
                "EMPID" => "1424",
                "VL" => "8.83",
                "SL" => "8.83"
            ],
            [
                "EMPID" => "1458",
                "VL" => "5.89",
                "SL" => "5.89"
            ]
        ];
    }
}
