<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use DateTime;
use Illuminate\Http\Request;

class ComputationCtrl extends Controller
{
    public function computeMinutes($base_time, $end_time)
    {
        $minutes = 0;

        $date1 = new \DateTime($base_time->format('Y-m-d H:i'));
        $date2 = new \DateTime($end_time->format('Y-m-d H:i'));
        $interval = $date1->diff($date2);
        $minutes += $interval->format('%i');
        $minutes += $interval->format('%h') * 60;

        return $minutes;
    }

    public function isBetweenNightDiff(string $tr_date)
    {

        $nightdiff_time = [1, 2, 3, 4, 5, 6, 22, 23, 00];

        $date = new DateTime($tr_date);
        $time = $date->format('H');

        return in_array((int) $time, $nightdiff_time);
    }

    
}
