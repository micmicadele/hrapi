<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluatorBody extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tEvaluatorbody';

    public $timestamps = false;
}
