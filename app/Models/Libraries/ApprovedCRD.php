<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedCRD extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tLBT_CdrHist';

    protected $primaryKey = 'RecordNo';

    protected $fillable = [
        'DateFiled',
        'EmpId',
        'Date1',
        'Date2',
        'TimeId1',
        'TimeId2',
        'Reason',
        'Approved1',
        'Approved2',
        'Approved3',
        'Approved4',
        'Approved5',
        'FinalStatus',
        'Uploaded',
        'Remarks',
        'Cancelled',
        'approvernote1',
        'approvernote2',
        'approvernote3',
        'approvernote4',
        'approvernote5',
        'apprdate1',
        'apprdate2',
        'apprdate3',
        'apprdate4',
        'apprdate5',
        'forwardto',
        'numdays',
        'is_deleted'
    ];

    public $timestamps = false;
}
