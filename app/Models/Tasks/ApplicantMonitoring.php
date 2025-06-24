<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicantMonitoring extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tApplicant';
    protected $primaryKey = "id";
    protected $fillable = [
        'mrfID',
        'firstName',
        'middleName',
        'lastName',
        'statusOfEmployment',
        'hrInterview',
        'hrInterviewPersonnel',
        'hrInterviewZoom',
        'interviewDate',
        'deptHeadInterview',
        'deptHeadInterviewPersonnel',
        'deptHeadInterviewZoom',
        'deptHeadInterviewDate',
        'presidentApprovalDate',
        'preEmpDate',
        'preEmpDateTo',
        'preEmpStatus',
        'BIreport',
        'targetHiringdate',
        'dateHired',
        'applicationStatus',
        'modifiedBy',
        'modifiedDate',
        'salary',
        'remarks',
        'applicantSource',
    ];

    public $timestamps = false;
}
