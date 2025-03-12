<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkipLevelBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tSkipLevelEvaluation';
    protected $primaryKey = "id";
    protected $fillable = [
        'posted',
        'skip_level_head_id',
        'empid',
        'G1Q1',
        'G1Q2',
        'G1Q3',
        'G1Q4',
        'G1Q5',
        'G1Q6',
        'G2Q1',
        'G2Q2',
        'G2Q3',
        'G2Q4',
        'G2Q5',
        'G3Q1',
        'G3Q2',
        'G3Q3',
        'G3Q4',
        'G3Q5',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public $timestamps = false;
}
