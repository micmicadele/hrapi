<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemporaryBranchAssignment extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tbl_temporary_branch';
    protected $primaryKey = 'id';

    protected $fillable =
    [
        'EmpID',
        'Division',
        'From',
        'To',
        'Remarks',
        'previous_approver',
        'status',
    ];

    public $timestamps = true;
}
