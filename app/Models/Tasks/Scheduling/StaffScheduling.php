<?php

namespace App\Models\Tasks\Scheduling;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffScheduling extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tbl_staff_scheduling';
    protected $primaryKey = 'schedule_id';

    protected $fillable = [
        'title',
        'division',
        'payfreq',
        'period_from',
        'period_to',
        'status',
        'approver',
    ];

    public $timestamps = true;
}
