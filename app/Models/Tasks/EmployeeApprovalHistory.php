<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeApprovalHistory extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tLBT_4WardApprHistory';

    protected $fillable = [
        'RecordNo',
        'particulars',
        'EmpId',
        'DateForwarded',
    ];

    public $timestamps = false;
}
