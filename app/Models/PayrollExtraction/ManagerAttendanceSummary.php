<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagerAttendanceSummary extends Model
{
    use HasFactory;

    protected $table = 'tSummOfManagersAttendance';
    protected $fillable =
    [
        'empid',
        'wname',
        'pay_freq',
        'pay_year',
        'pay_month',
        'total_days_of_month',
        'required_rendered_hours',
        'total_rendered_hours',
    ];

    public $timestamps = false;
}
