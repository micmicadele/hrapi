<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffToSupBody extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tStaffToSupEval';
    protected $primaryKey = 'staff_to_sup_head_id';
    protected $fillable = [
        'posted',
        'staff_to_sup_head_id',
        'G1Q1',
        'G1Q2',
        'G1Q3',
        'G1Q4',
        'G1Q5',
        'G2Q1',
        'G2Q2',
        'G2Q3',
        'G2Q4',
        'G3Q1',
        'G3Q2',
        'G3Q3',
        'G3Q4',
        'G3Q5',
        'G3Q6',
        'G4Q1',
        'G4Q2',
        'G4Q3',
        'G4Q4',
        'G5Q1',
        'G5Q2',
        'G5Q3',
        'G5Q4',
        'G5Q5',
        'G5Q6',
        'empid',
        'created_by',
        'language',
    ];

    public $timestamps = true;
}
