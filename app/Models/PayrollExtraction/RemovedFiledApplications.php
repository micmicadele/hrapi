<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RemovedFiledApplications extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tLBT_Removal';
    protected $fillable =
    [
        'DateFiled',
        'EmpId',
        'Type',
        'OrigSched',
        'StartDate',
        'EndDate',
        'Reason',
        'Remarks',
    ];

    public $timestamps = false;
}
