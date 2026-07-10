<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdjustmentRequest extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tAdjRequest';
    protected $primaryKey = 'adjid';

    protected $fillable =
    [
        'adjid',
        'empid',
        'adjustment',
        'otno',
        'otdetails',
        'startperiod',
        'endperiod',
        'month',
        'year',
        'payfreq',
        'adjdate',
        'amt',
        'min',
        'day',
        'reason',
        'remarks',
        'checkedby_remarks',
        'reviewby_remarks',
        'notedby_remarks',
        'approver_remarks',
        'recommending_approval',
        'postedby_remarks',
        'noted',
        'approved',
        'status',
        'forwardto',
        'encodedby',
        'dateencode',
        'datepost',
        'loanid',
    ];

    public $timestamps = false;
}
