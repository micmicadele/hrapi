<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceSummaryThirtheent extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tSummOfThirtheenthMonth';
    protected $primaryKey = 'EmpID';
    protected $fillable =
    [
        'EmpID',
        'division',
        'crediting_year',
        'pay_year',
        'pay_month',
        'pay_freq',
        'days_worked',
        'absences',
        'suspensions',
        'vacation_leave',
        'emergency_leave',
        'sick_leave',
        'paternity_leave',
        'maternity_leave',
        'bereavement_leave',
        'magna_carta_leave',
        'updated_by',
    ];

    public $timestamps = true;
}
