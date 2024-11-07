<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluatorHead extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tEvaluatorhead';

    public $timestamps = false;
}
