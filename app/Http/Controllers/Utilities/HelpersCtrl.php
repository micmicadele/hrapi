<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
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
        date_default_timezone_set("Asia/Hong_Kong");
        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => $data->program_name,
            'action_type' => $data->action_type,
            'dateandtime' => date('Y-m-d h:i:s'),
            'empid' => $data->UserID,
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
            DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            'Positn',
            'Division',
        )
            ->where('EmpID', $EmpID)
            ->first();

        return $data;
    }

    public function loadLeaveLedger()
    {

        $data = [
            ['empid' => 1505, 'vl' => 1.25, 'sl' => 1.25],
            ['empid' => 1465, 'vl' => 5.32, 'sl' => 5.32],
            ['empid' => 948, 'vl' => 12.5, 'sl' => 41],
            ['empid' => 1200, 'vl' => 12, 'sl' => 18.5],
            ['empid' => 1274, 'vl' => 20.15, 'sl' => 19.65],
            ['empid' => 1348, 'vl' => 11, 'sl' => 16.35],
            ['empid' => 1285, 'vl' => 8.5, 'sl' => 12.44],
            ['empid' => 1282, 'vl' => 14.48, 'sl' => 13.98],
            ['empid' => 1447, 'vl' => 7.02, 'sl' => 7.02],
            ['empid' => 352, 'vl' => 14, 'sl' => 45],
            ['empid' => 1459, 'vl' => 5.60, 'sl' => 5.60],
            ['empid' => 354, 'vl' => 11, 'sl' => 45],
            ['empid' => 1428, 'vl' => 8.39, 'sl' => 8.39],
            ['empid' => 101, 'vl' => 14, 'sl' => 43],
            ['empid' => 1504, 'vl' => 1.67, 'sl' => 1.67],
            ['empid' => 160, 'vl' => 11, 'sl' => 44],
            ['empid' => 210, 'vl' => 12, 'sl' => 9],
            ['empid' => 882, 'vl' => 11, 'sl' => 18.5],
            ['empid' => 307, 'vl' => 7, 'sl' => 41],
            ['empid' => 1264, 'vl' => 3, 'sl' => 26.62],
            ['empid' => 1370, 'vl' => 13.64, 'sl' => 13.64],
            ['empid' => 1366, 'vl' => 7, 'sl' => 13.56],
            ['empid' => 1429, 'vl' => 8.35, 'sl' => 8.35],
            ['empid' => 1382, 'vl' => 11.94, 'sl' => 12.94],
            ['empid' => 1113, 'vl' => 13, 'sl' => 42],
            ['empid' => 158, 'vl' => 0, 'sl' => 9.5],
            ['empid' => 1427, 'vl' => 8.39, 'sl' => 8.39],
            ['empid' => 1318, 'vl' => 8, 'sl' => 13.67],
            ['empid' => 1400, 'vl' => 10.52, 'sl' => 10.52],
            ['empid' => 1450, 'vl' => 6.81, 'sl' => 6.81],
            ['empid' => 212, 'vl' => 7, 'sl' => 45],
            ['empid' => 751, 'vl' => 12, 'sl' => 42],
            ['empid' => 1436, 'vl' => 7.94, 'sl' => 7.94],
            ['empid' => 308, 'vl' => 6, 'sl' => 35],
            ['empid' => 1477, 'vl' => 3.67, 'sl' => 3.67],
            ['empid' => 1082, 'vl' => 15, 'sl' => 27.5],
            ['empid' => 1367, 'vl' => 6.14, 'sl' => 9.64],
            ['empid' => 28, 'vl' => 7, 'sl' => 45],
            ['empid' => 274, 'vl' => 7, 'sl' => 40.5],
            ['empid' => 720, 'vl' => 12.5, 'sl' => 45],
            ['empid' => 1260, 'vl' => 5.69, 'sl' => 20.19],
            ['empid' => 1456, 'vl' => 5.97, 'sl' => 5.97],
            ['empid' => 942, 'vl' => 14, 'sl' => 45],
            ['empid' => 271, 'vl' => 3, 'sl' => 9],
            ['empid' => 1045, 'vl' => 6, 'sl' => 24],
            ['empid' => 1092, 'vl' => 12, 'sl' => 3],
            ['empid' => 1373, 'vl' => 14.07, 'sl' => 14.07],
            ['empid' => 939, 'vl' => 13, 'sl' => 36],
            ['empid' => 1503, 'vl' => 1.67, 'sl' => 1.67],
            ['empid' => 945, 'vl' => 9, 'sl' => 45],
            ['empid' => 176, 'vl' => 12, 'sl' => 45],
            ['empid' => 727, 'vl' => 13, 'sl' => 26],
            ['empid' => 448, 'vl' => 14, 'sl' => 35],
            ['empid' => 1399, 'vl' => 10.52, 'sl' => 8.02],
            ['empid' => 975, 'vl' => 9, 'sl' => 14.5],
            ['empid' => 910, 'vl' => 10, 'sl' => 18],
            ['empid' => 256, 'vl' => 10, 'sl' => 45],
            ['empid' => 814, 'vl' => 6, 'sl' => 0.5],
            ['empid' => 1204, 'vl' => 15, 'sl' => 30.5],
            ['empid' => 1423, 'vl' => 8.99, 'sl' => 1.49],
            ['empid' => 1401, 'vl' => 10.52, 'sl' => 10.52],
            ['empid' => 1228, 'vl' => 12, 'sl' => 20],
            ['empid' => 1296, 'vl' => 13.51, 'sl' => 10.51],
            ['empid' => 1140, 'vl' => 13.5, 'sl' => 40.5],
            ['empid' => 1148, 'vl' => 7, 'sl' => 12],
            ['empid' => 1347, 'vl' => 10.4, 'sl' => 14.35],
            ['empid' => 739, 'vl' => 4, 'sl' => 11.5],
            ['empid' => 569, 'vl' => 13, 'sl' => 45],
            ['empid' => 940, 'vl' => 3.5, 'sl' => 33],
            ['empid' => 878, 'vl' => 12, 'sl' => 26.5],
            ['empid' => 1167, 'vl' => 11, 'sl' => 45],
            ['empid' => 173, 'vl' => 11.5, 'sl' => 45],
            ['empid' => 10, 'vl' => 14.5, 'sl' => 45],
            ['empid' => 1449, 'vl' => 6.81, 'sl' => 6.81],
            ['empid' => 281, 'vl' => 9, 'sl' => 44.5],
            ['empid' => 1102, 'vl' => 11, 'sl' => 45],
            ['empid' => 1496, 'vl' => 2.70, 'sl' => 2.7],
            ['empid' => 1171, 'vl' => 9.50, 'sl' => 31],
            ['empid' => 1226, 'vl' => 13.30, 'sl' => 31.29],
            ['empid' => 1316, 'vl' => 15.67, 'sl' => 19.67],
            ['empid' => 1416, 'vl' => 7.92, 'sl' => 9.92],
            ['empid' => 1397, 'vl' => 8.77, 'sl' => 8.77],
            ['empid' => 247, 'vl' => 11, 'sl' => 44],
            ['empid' => 1506, 'vl' => 0.52, 'sl' => 0.524193548],
            ['empid' => 1455, 'vl' => 6.49, 'sl' => 6.49],
            ['empid' => 1500, 'vl' => 2.14, 'sl' => 2.14],
            ['empid' => 1481, 'vl' => 3.55, 'sl' => 3.55],
            ['empid' => 1462, 'vl' => 5.36, 'sl' => 5.36],
            ['empid' => 56, 'vl' => 11, 'sl' => 44],
            ['empid' => 1466, 'vl' => 4.68, 'sl' => 4.68],
            ['empid' => 1452, 'vl' => 6.81, 'sl' => 6.81],
            ['empid' => 323, 'vl' => 12, 'sl' => 45],
            ['empid' => 1275, 'vl' => 5, 'sl' => 3.87],
            ['empid' => 1358, 'vl' => 12.56, 'sl' => 16.06],
            ['empid' => 1448, 'vl' => 7.02, 'sl' => 7.02],
            ['empid' => 350, 'vl' => 8, 'sl' => 45],
            ['empid' => 1431, 'vl' => 8.19, 'sl' => 8.19],
            ['empid' => 69, 'vl' => 6, 'sl' => 45],
            ['empid' => 85, 'vl' => 13, 'sl' => 44],
            ['empid' => 1259, 'vl' => 8, 'sl' => 28.19],
            ['empid' => 1209, 'vl' => 5, 'sl' => 8],
            ['empid' => 293, 'vl' => 8.5, 'sl' => 44],
            ['empid' => 290, 'vl' => 4, 'sl' => 31],
            ['empid' => 1243, 'vl' => 4, 'sl' => 19],
            ['empid' => 525, 'vl' => 9, 'sl' => 45],
            ['empid' => 1327, 'vl' => 10, 'sl' => 11.78],
            ['empid' => 59, 'vl' => 15, 'sl' => 45],
            ['empid' => 678, 'vl' => 10, 'sl' => 26],
            ['empid' => 1486, 'vl' => 3.10, 'sl' => 3.1],
            ['empid' => 219, 'vl' => 18, 'sl' => 41],
            ['empid' => 260, 'vl' => 6, 'sl' => 15],
            ['empid' => 136, 'vl' => 15, 'sl' => 45],
            ['empid' => 1172, 'vl' => 9, 'sl' => 39],
            ['empid' => 1483, 'vl' => 3.35, 'sl' => 3.35],
            ['empid' => 944, 'vl' => 10, 'sl' => 0],
            ['empid' => 276, 'vl' => 15, 'sl' => 45],
            ['empid' => 1299, 'vl' => 13.5, 'sl' => 12.69],
            ['empid' => 5, 'vl' => 15, 'sl' => 45],
            ['empid' => 827, 'vl' => 11, 'sl' => 36],
            ['empid' => 552, 'vl' => 5, 'sl' => 9],
            ['empid' => 1170, 'vl' => 15, 'sl' => 33.5],
            ['empid' => 978, 'vl' => 7, 'sl' => 21],
            ['empid' => 1463, 'vl' => 5.36, 'sl' => 5.36],
            ['empid' => 1277, 'vl' => 17.09, 'sl' => 3.09],
            ['empid' => 1173, 'vl' => 12.50, 'sl' => 41.5],
            ['empid' => 54, 'vl' => 7, 'sl' => 7.5],
            ['empid' => 1068, 'vl' => 13, 'sl' => 30],
            ['empid' => 1069, 'vl' => -0.5, 'sl' => 40],
            ['empid' => 1324, 'vl' => 14, 'sl' => 16.36],
            ['empid' => 397, 'vl' => 9.5, 'sl' => 30],
            ['empid' => 500, 'vl' => 11, 'sl' => 45],
            ['empid' => 131, 'vl' => 11, 'sl' => 45],
            ['empid' => 973, 'vl' => 8, 'sl' => 27],
            ['empid' => 413, 'vl' => 15, 'sl' => 45],
            ['empid' => 57, 'vl' => 15, 'sl' => 45],
            ['empid' => 6, 'vl' => 8, 'sl' => 45],
            ['empid' => 522, 'vl' => 10, 'sl' => 23],
            ['empid' => 718, 'vl' => -1, 'sl' => 32],
            ['empid' => 1272, 'vl' => 14.85, 'sl' => 1.85],
            ['empid' => 615, 'vl' => 12.0, 'sl' => 45],
            ['empid' => 1460, 'vl' => 5.36, 'sl' => 5.36],
        ];

        foreach ($data as $val) {
            $empid = $val['empid'];
            $vl =  $val['vl'];
            $sl = $val['sl'];

            LeaveHistory::where('empid', '=', $empid)
                ->where('nyear', '=', 2024)
                ->update([
                    'slbalance' => $sl,
                    'vlbalance' => $vl,
                    'remarks' => 'July 7, 2024 - CREDITS LOADED BY MIS (WITH EXCEL FROM HR)'
                ]);
        }

        return response()->json(['message' => 'Leave Credits has been updated!']);
    }
}
