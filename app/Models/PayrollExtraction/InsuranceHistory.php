<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsuranceHistory extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tInsuranceHist';
    protected $fillable =
    [
        'EmpID',
        'InsID',
        'InsGroup',
        'Descript',
        'PremAmt',
        'PayPeriod',
        'pmonth',
        'pyear',
    ];
}
