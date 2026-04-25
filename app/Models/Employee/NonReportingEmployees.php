<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NonReportingEmployees extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tbl_non_reporting_employees';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'empid',
        'periodFrom',
        'periodTo',
        'remarks',
        'requested_by',
        'type',
        'last_log',
        'days_absent',
        'approved_by',
        'forwarded_to',
        'status',
    ];

    protected $casts = [
        'type' => 'integer',
    ];

    public $timestamps = true;
}
