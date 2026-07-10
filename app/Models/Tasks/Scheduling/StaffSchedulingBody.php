<?php

namespace App\Models\Tasks\Scheduling;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffSchedulingBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tbl_staff_scheduling_body';

    protected $primaryKey = 'id';
    protected $fillable = [
        'head_id',
        'EmpID',
        'in1',
        'out1',
        'in2',
        'out2',
        'rd',
        'is_next_day',
        'status'
    ];

    public $timestamps = true;
}
