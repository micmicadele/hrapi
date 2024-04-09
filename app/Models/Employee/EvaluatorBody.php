<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluatorBody extends Model
{
    use HasFactory;
    protected $table = 'tEvaluatorbody';

    public $timestamps = false;
}
