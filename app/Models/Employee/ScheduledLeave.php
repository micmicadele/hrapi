<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledLeave extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tScheduledLeave';
    protected $primaryKey = 'id';

    protected $fillable = [
        'empID',
        'leaveFrom',
        'leaveTo',
        'totalLeave',
        'nyear',
        'modifiedBy',
        'modifiedAt',
        'isRescheduled',
        'reschedReference',
        'approver',
    ];

    public $timestamps = false;
}
