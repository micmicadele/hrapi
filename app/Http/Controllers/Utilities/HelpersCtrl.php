<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Libraries\LBUsers;
use App\Models\Other\HistoryTracker;
use DateTime;
use Illuminate\Http\Request;

class HelpersCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;
        $pay_month = $pay_month;

        //date range (start and end) on chosen month
        $start_period = $pay_year . '-' . $pay_month . '-' . '01';
        $end_period =  date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function getYearsInService(string $employee_id)
    {
        $server = 'http://172.28.1.2';

        $imgsrc =  $server  . '/Photo/' . $employee_id . ".png";
        $type = '.png';


        if (!file_exists($imgsrc)) {
            $imgsrc =  $server . '/Photo/' .  $employee_id . ".jpg";
            $type = '.jpg';
            if (file_exists($imgsrc)) {
                $hasImage = true;
            } else {
                $imgsrc =   $server . '/Photo/' .  $employee_id . ".jpeg";
                $type = '.jpeg';
                if (file_exists($imgsrc)) {
                    $hasImage = true;
                } else {
                    $type = ''; // No image found
                    $hasImage = false;
                }
            }
        }

        return (array) ['source' => $imgsrc, 'has_image' => $hasImage, 'type' => $type];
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
}
