<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedTimeAdjustment extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tDtrAdj';
    protected $primaryKey = 'adjno';

    protected $fillable = [
        'empid',
        'in1',
        'out1',
        'in2',
        'out2',
        'editin1',
        'edit1out',
        'edit2in',
        'edit2out',
        'trdate',
        'reason',
        'notedby',
        'notedby_remarks',
        'approvedby',
        'approver_remarks',
        'postedby',
        'postedby_remarks',
        'requestdate',
        'status',
        'year',
        'latedate',
        'hrRemarks',
        'is_deleted',
    ];

    public $timestamps = false;
}
