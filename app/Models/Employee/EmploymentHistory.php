<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmploymentHistory extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tEmployment';
    protected $primaryKey = "uid";

    protected $fillables = [
        'EmpId',
        'dFrom',
        'CoName',
        'division',
        'Department',
        'Positn',
        'Salary',
        'Remarks',
        'edited',
        'lastupdated',
        'lastupdatedon',
        'prorateid',
    ];

    public $timestamps = true;
}
