<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeSuspensions extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tSuspension';
    protected $primaryKey = "uid";

    protected $fillable = [
        'empid',
        'dFrom',
        'dTo',
        'remarks',
        'done',
        'headuid',
        'otherda',
    ];

    public $timestamps = false;
}
