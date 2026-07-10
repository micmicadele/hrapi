<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeDependents extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tDependents';
    protected $primaryKey = "uid";

    protected $fillable = [
        'EmpId',
        'DepName',
        'DepRelation',
        'DepDOB',
        'DepFcId',
        'DepFcPrem',
        'remarks',
    ];

    public $timestamps = false;
}
