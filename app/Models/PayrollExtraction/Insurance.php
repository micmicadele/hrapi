<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Insurance extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tInsurance';
    protected $fillable =
    [
        'EmpID',
        'InsID',
        'POLNO',
        'ACOVER',
        'PREM',
        'HOLDER',
        'PayPeriod',
        'Incept',
        'NOTES',
        'Done',
        'term',
        'DeductUntil',
    ];
}
