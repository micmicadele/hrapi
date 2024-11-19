<?php

namespace App\Models\Tasks\Scheduling;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffSchedulingBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'staff_scheduling_body';

    protected $primaryKey = 'id';
    protected $fillable = [
        'head_id',
        'EmpID',
        'mondayID',
        'tuesdayID',
        'wednesdayID',
        'thursdayID',
        'fridayID',
        'saturdayID',
        'sundayID',
        'status'
    ];

    public $timestamps = true;
}
