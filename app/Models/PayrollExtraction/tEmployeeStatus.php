<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tEmployeeStatus extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tEmployee_status';
    protected $primaryKey = 'uid';

    protected $fillable =
    [
        'empid',
        'payfreq',
        'reason',
        'include',
        'exclude',
        'separation',
        'remarks',
        'in_payroll',
        'payrollcutoff',
        'updateby',
        'updatedate',
        'posted',
        'postdate',
        'cancel',
        'language',
        'startdate'
    ];

    public $timestamps = false;
}
