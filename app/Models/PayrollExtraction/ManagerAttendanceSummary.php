<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagerAttendanceSummary extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tSummOfManagersAttendance';
    protected $primaryKey = 'uid';

    protected $fillable =
    [
        'empid',
        'wname',
        'pay_freq',
        'pay_year',
        'pay_month',
        'total_days_of_month',
        'required_rendered_hours',
        'lost_hours',
        'excess_hours',
        'el',
        'vl',
        'sl',
        'ob',
        'ml',
        'pl',
        'bl',
        'wfh',
        'total_rendered_hours',
        'hol',
        'rd',
        'awop',
        'mcl',
    ];

    public $timestamps = false;
}
