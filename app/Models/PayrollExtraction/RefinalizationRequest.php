<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RefinalizationRequest extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tbl_finalization_requests';
    protected $fillable =
    [
        'pay_freq',
        'pay_month',
        'pay_year',
        'division',
        'status',
        'approver',
    ];

    public $timestamps = true;
}
