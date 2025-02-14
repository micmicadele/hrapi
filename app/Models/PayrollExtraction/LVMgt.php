<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LVMgt extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tLvMgt';

    protected $primaryKey = 'LeaveID';
    protected $fillable =
    [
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
        'is_deleted'
    ];

    public $timestamps = false;
}
