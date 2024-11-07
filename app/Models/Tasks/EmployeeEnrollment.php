<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeEnrollment extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tLBT_Users';
    protected $primaryKey = 'EmpId';

    protected $fillable = [
        'EmpId',
        'PWord',
        'IPAddress',
        'Supervisor',
        'Manager',
        'Executive1',
        'Executive2',
        'Executive3',
        'nPort',
        'Enrolled',
        'ObCategory',
        'CategDesc',
        'Area',
        'Remarks',
    ];

    public $timestamps = false;
}
