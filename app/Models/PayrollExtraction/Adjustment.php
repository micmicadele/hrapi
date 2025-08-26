<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Adjustment extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tAdjustment';
    protected $fillable =
    [
        'empid',
        'adjid',
        'tax',
        'descript',
        'amt',
        'minday',
        'pmonth',
        'pyear',
        'remarks',
        'EffectivityDate',
        'AdjustmentCategory',
        'adjnumber',
        'posted',
    ];

    public $timestamps = false;
}
