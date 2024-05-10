<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Libraries\LBUsers;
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
        $data = tEmployee::select(DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"), 'Positn')
        ->where('EmpID', $EmpID)
        ->first();

        return $data;
    }
}
