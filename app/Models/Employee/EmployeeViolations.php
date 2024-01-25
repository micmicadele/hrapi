<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeViolations extends Model
{
    use HasFactory;

    protected $table = 'tViolation';
    protected $primaryKey = "UniqueId";

    protected $fillable = [
        'susdates'
    ];

    public $timestamps = false;
}
