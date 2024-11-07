<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLoan extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tLoan';
    protected $primaryKey = 'LoanID';

    protected $fillable =
    [
        'EmpID',
        'LTypeID',
        'LSubID',
        'LoanDue',
        'LoanBal',
        'LDate',
        'LoanAmt',
        'LPeriod',
        'Terms',
        'InstNo',
        'Descript',
        'RefNo',
        'Dept',
        'FirstDueDate',
        'Done',
        'PMonth',
        'PYear',
        'lastupated',
        'lastupdatedon',
        'lastupdateby',
        'dateencode',
        'ktfLoanID',
        'IntBal',
    ];

    public $timestamps = false;
}
