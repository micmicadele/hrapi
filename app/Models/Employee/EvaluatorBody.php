<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluatorBody extends Model
{
    use HasFactory;

    protected $table = 'tEvaluatorbody';
    protected $connection = 'sqlsrv';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'empid',
        'head',
        'code',
        'sub',
        'attribute',
        'remarks',
        'type',
        'punctual',
        'accuracy',
        'startperiod',
        'endperiod',
        'ordinal',
        'evaluatorremarks',
        'na',
        'headuid',
    ];

    public $timestamps = false;
}
