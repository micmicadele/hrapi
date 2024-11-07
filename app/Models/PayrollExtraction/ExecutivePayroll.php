<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExecutivePayroll extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tExecutivePayroll';
}
