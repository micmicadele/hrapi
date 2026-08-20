<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmploymentRecords extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tEmployment';
    protected $primaryKey = 'uid';

    protected $fillable = [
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

    public $timestamps = false;
}
