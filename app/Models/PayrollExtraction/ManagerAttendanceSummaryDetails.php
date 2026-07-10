<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagerAttendanceSummaryDetails extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tManagerAttendanceDetails';
    protected $fillable =
    [
        'empid',
        'pay_year',
        'pay_month',
        'transaction_date',
        'total_minutes',
        'total_hours',
        'minutes_over_hour',
    ];

    public $timestamps = false;
}
