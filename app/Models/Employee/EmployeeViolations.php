<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeViolations extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tViolation';
    protected $primaryKey = "UniqueId";

    protected $fillable = [
        'empid',
        'violationtype',
        'description',
        'vid',
        'ordinal',
        'vdate',
        'penalty',
        'datefiled',
        'susdates',
        'memoserved',
        'done',
        'remarks',
        'MemoFrom',
        'PrevVio',
        'detail',
        'cancel',
        'cancelby',
        'reason',
        'suspenfiled',
        'editedby',
    ];

    public $timestamps = false;
}
