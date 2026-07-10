<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvanceSched extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tAdvanceSched';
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
