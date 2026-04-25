<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveEditRequests extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tLBT_LeaveEditApproval';
    protected $primaryKey = "RecordNo";

    protected $fillable = [
        'empid',
        'slbalance',
        'vlbalance',
        'vlearned',
        'slearned',
        'slused',
        'vlused',
        'comments',
        'requested_by',
        'approved_by',
        'forwarded_to',
        'status',
    ];

    public $timestamps = true;
}
