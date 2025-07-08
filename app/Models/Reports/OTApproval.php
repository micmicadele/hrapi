<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OTApproval extends Model
{
    use HasFactory;
    protected $table = 'tLBT_4ApprOt';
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
