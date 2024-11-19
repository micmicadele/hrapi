<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedLeave extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tLvMgt';

    protected $fillable = [
        'LeaveID',
        'EmpID',
        'LvType',
        'dFrom',
        'dTo',
        'NumDays',
        'Description',
        'FileDate',
        'SkedLvDate',
        'LStatus',
        'SVisor',
        'DeptMgrStatus',
        'DeptMgr',
        'HROStatus',
        'HRO',
        'PayType',
        'UserDate',
        'UserID',
        'done',
        'DateUploaded',
    ];

    public $timestamps = false;
}
