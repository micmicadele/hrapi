<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveApproval extends Model
{
    use HasFactory;
    protected $table = 'tLBT_4ApprLv';
    protected $primaryKey = 'UniqueID';

    protected $fillable = [
        'ApproverID',
        'EmpId',
        'RecordNo',
        'cStatus',
        'ApprLevel',
        'DateForwarded',
    ];

    public $timestamps = false;
}
