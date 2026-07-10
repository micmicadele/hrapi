<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tLBT_LvHist';

    protected $primaryKey = 'RecordNo';
    protected $fillable = [
        'DateFiled',
        'EmpId',
        'LeaveType',
        'OrigSched',
        'StartDate',
        'EndDate',
        'NoOfDays',
        'Reason',
        'Approved1',
        'Approved2',
        'Approved3',
        'Approved4',
        'Approved5',
        'FinalStatus',
        'PayType',
        'Uploaded',
        'Resched',
        'RestDay1',
        'RestDay2',
        'ApproverNote',
        'LastApprover',
        'Cancelled',
        'appr1date',
        'appr2date',
        'appr3date',
        'appr4date',
        'appr5date',
        'approvernote1',
        'approvernote2',
        'approvernote3',
        'approvernote4',
        'approvernote5',
        'remarks',
        'forwardto',
        'is_deleted'
    ];

    public $timestamps = false;
}
