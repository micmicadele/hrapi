<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UTHist extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tLBT_UtHist';

 
    protected $primaryKey = 'RecordNo';


    protected $fillable = [
        'DateFiled',
        'EmpId',
        'UtDate',
        'UtTime',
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
        'appr1date',
        'appr2date',
        'appr3date',
        'appr4date',
        'appr5date',
        'forwardto',
        'is_deleted'
    ];

    public $timestamps = false;
}
