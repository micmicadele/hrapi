<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryHistory extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'zxBSAmt_old';
    protected $primaryKey = "EmpID";

    protected $fillable = [
        'EmpID',
        'BSAmt',
        'ECOLA',
        'AllowT',
        'TShield',
        'GPTD',
        'GROSS',
        'WTTD',
        'DWTD',
        'UserID',
        'UserDate',
    ];

    public $timestamps = false;
}
