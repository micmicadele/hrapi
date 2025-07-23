<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LateArrivalConsiderationHist extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tLBT_LateArrivalConsideration';
    protected $primaryKey = 'RecordNo';

    protected $fillable = [
        'EmpId',
        'trdate',
        'DateFiled',
        'reason',
        'Approved1',
        'Approved2',
        'Approved3',
        'Approved4',
        'FinalStatus',
        'Remarks',
        'Cancelled',
        'forwardto',
        'is_deleted'
    ];

    public $timestamps = false;
}
