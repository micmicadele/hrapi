<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceSummary extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tSummOfAttendance';
    protected $fillable =
    [
        'empid',
        'wname',
        'days_work',
        'absent',
        'suspension',
        'late',
        'undertime',
        'night_diff',
        'official_business',
        'work_from_home',
        'work_suspension',
        'vacation_leave',
        'emergency_leave',
        'sick_leave',
        'bereavement_leave',
        'magna_carta_leave',
        'paternity_leave',
        'unrendered_SH',
        'rendered_SH',
        'unrendered_LH',
        'rendered_LH',
        'rest_days',
        'total',
        'pyear',
        'pmonth',
        'division',
        'pay_freq',
        'ot_count',
    ];

    public $timestamps = false;
}
