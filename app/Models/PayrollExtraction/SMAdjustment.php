<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMAdjustment extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tSMAdj';
    protected $fillable =
    [
        'empid',
        'adjid',
        'tax',
        'descript',
        'amt',
        'startperiod',
        'endperiod',
        'minday',
        'remarks',
        'EffectivityDate',
        'adjnumber',
    ];
}
