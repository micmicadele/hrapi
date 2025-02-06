<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedOB extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tFldWork';

    protected $primaryKey = 'WorkID';

    protected $fillable = [
        'EmpID',
        'DestLoc',
        'OrigLoc',
        'dFrom',
        'bDepTime',
        'EstNumDays',
        'Description',
        'FileDate',
        'FwStatus',
        'SVisor',
        'DeptMgrStatus',
        'DeptMgr',
        'HROStatus',
        'HRO',
        'ConPer',
        'Office',
        'ActNumDaysDuty',
        'ActNumDaysAll',
        'dDeptDate',
        'dDepTime',
        'dArvDate',
        'dArvTime',
        'UserDate',
        'UserID',
        'done',
        'DateUploaded',
        'accomplishment',
        'ArvDateEdit',
        'ExecArvDate',
        'is_deleted'
    ];

    public $timestamps = false;
}
