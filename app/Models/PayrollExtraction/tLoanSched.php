<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLoanSched extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tLoanSched';
    protected $fillable =
    [
        'empid',
        'Ma',
        'Previous',
        'MaPay',
        'PrevPay',
        'pmonth',
        'pyear',
        'remarks',
    ];
}
