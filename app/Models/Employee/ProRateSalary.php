<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProRateSalary extends Model
{
    use HasFactory;

    protected $table = 'tProRate_salary';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'headuid',
        'paymonth',
        'payyear',
        'particulars',
    ];

    public $timestamps = true;
}
