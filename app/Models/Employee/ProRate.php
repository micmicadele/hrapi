<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProRate extends Model
{
    use HasFactory;
    protected $table = 'tProRate';
    protected $primaryKey = 'uid';
    protected $fillable = [
        'EmpID',
        'OldSalary',
        'NewSalary',
        'EffectiveDate',
        'CutoffDate',
        'posted',
        'recorduid',
    ];

    public $timestamps = true;
}
