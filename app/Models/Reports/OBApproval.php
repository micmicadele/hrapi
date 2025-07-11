<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OBApproval extends Model
{
    use HasFactory;
    protected $table = 'tLBT_4ApprOb';
    protected $primaryKey = 'UniqueID';

    protected $fillable = [
        'ApproverID',
        'EmpId',
        'RecordNo',
        'cStatus',
        'ApprLevel',
        'ForLunch',
        'DateForwarded',
    ];

    public $timestamps = false;
}
