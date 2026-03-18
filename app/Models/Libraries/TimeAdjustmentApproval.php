<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeAdjustmentApproval extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tAdjApproval';
    protected $primaryKey = 'UniqueID';

    protected $fillable = [
        'ApproverID',
        'EmpId',
        'RecordNo',
        'cStatus',
        'ApprLevel',
    ];

    public $timestamps =  false;
}
