<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReFinalization extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tReFinalization';
    protected $fillable =
    [
        'remarks',
        'pmonth',
        'pyear',
        'approver',
        'approver_at',
        'status',
        'requested_by',
    ];
}
