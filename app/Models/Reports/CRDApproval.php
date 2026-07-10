<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRDApproval extends Model
{
    use HasFactory;

    protected $table = 'tLBT_4ApprCdr';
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
