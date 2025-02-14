<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OTHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tLBT_OtHist';

    protected $primaryKey = 'RecordNo';

    protected $fillable = [
        'DateFiled',
        'EmpId',
        'OtDate',
        'StartTime',
        'EndTime',
        'Purpose',
        'Approved1',
        'Approved2',
        'Approved3',
        'Approved4',
        'Approved5',
        'FinalStatus',
        'Uploaded',
        'Remarks',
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
        'forwardto',
        'trdate',
        'is_deleted'
    ];

    public $timestamps = false;
}
