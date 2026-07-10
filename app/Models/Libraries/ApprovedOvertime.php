<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedOvertime extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tOvertime';

    protected $primaryKey = 'OvID';

    protected $fillable = [
        'EmpID',
        'FylDate',
        'OvDate',
        'tFrom',
        'tTo',
        'OvPurpose',
        'OvStatus',
        'SVisor',
        'DeptMgrStatus',
        'DeptMgr',
        'HROStatus',
        'HRO',
        'VPStatus',
        'VP',
        'GMStatus',
        'GM',
        'TimeType',
        'UserID',
        'UserDate',
        'done',
        'DateUploaded',
        'trdate',
        'is_deleted'
    ];

    public $timestamps = false;
}
