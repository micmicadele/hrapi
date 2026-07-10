<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLoanHist extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tLoanHist';
    protected $fillable =
    [
        'empid',
        'lTypeID',
        'LoanID',
        'LoanAmt',
        'Descript',
        'LoanBal',
        'PMonth',
        'PYear',
        'balance_before_payment',
    ];
}
