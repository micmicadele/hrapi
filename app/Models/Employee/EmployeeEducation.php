<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeEducation extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tEducation';
    protected $primaryKey = "EmpId";

    protected $fillable = [
        'EmpId',
        'ESchool',
        'EFrom',
        'Eto',
        'ERemarks',
        'HSchool',
        'HFrom',
        'HTo',
        'HRemarks',
        'VSchool',
        'VCourse',
        'VFrom',
        'VTo',
        'VRemarks',
        'CSchool',
        'CCourse',
        'CFrom',
        'CTo',
        'CRemarks',
        'GradSchool1',
        'GradCourse1',
        'GradFrom1',
        'GradTo1',
        'GradRemarks1',
        'GradSchool2',
        'GradCourse2',
        'GradFrom2',
        'GradTo2',
        'GradRemarks2',
        'PRCLicense',
        'Remarks',
    ];

    public $timestamps = false;
}
