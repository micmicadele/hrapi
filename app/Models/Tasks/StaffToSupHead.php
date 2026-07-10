<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffToSupHead extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tStaffToSup';

    protected $fillable = [
        'empid',
        'evaluee',
        'evaluator',
        'year',
        'period',
        'date_posted',
        'status',
        'created_by'
    ];

    public $timestamps = true;
}
