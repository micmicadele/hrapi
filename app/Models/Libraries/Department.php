<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lbDept';
    protected $primaryKey = "DeptID";
    protected $fillable = [
        'DeptID',
        'DeptName',
        'EGType',
    ];

    public $timestamps = false;
}
