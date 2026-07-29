<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluatorHead extends Model
{
    use HasFactory;

    protected $table = 'tEvaluatorhead';
    protected $connection = 'sqlsrv';

    protected $primaryKey = 'HeadID';

    protected $fillable = [
        'EmpID',
        'Position',
        'Type',
        'Startperiod',
        'Endperiod',
        'ProfAttrib',
        'WorkAttrib',
        'PerAttrib',
        'TotalRate',
        'Firstevaluate',
        'Firstevaluatedate',
        'Secondevaluate',
        'Secondevaluatedate',
        'Thirdevaluate',
        'Thirdevaluatedate',
        'Final',
        'ApprLevel',
        'Posted',
        'postdate',
        'Forwardto',
        'is_deleted',
        'monthyear',
        'brcode',
        'lastupdate',
        'effectivity'
    ];

    public $timestamps = false;
}
