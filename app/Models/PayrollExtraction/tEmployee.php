<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tEmployee extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tEmployee';
    protected $primaryKey = 'EmpID';

    protected $fillable = [
        'BSalary',
        'PayrollCutoff',
        'payrollinclusion',
    ];

    public $timestamps = false;
}
