<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BoxToolBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tBoxToolEval';
    protected $primaryKey = 'box_tool_head_id';
    protected $fillable = [
        'posted',
        'box_tool_head_id',
        'G1Q1',
        'G1Q2',
        'G1Q3',
        'G1Q3P2',
        'G1Q4',
        'G1Q5',
        'G1Q6',
        'G1Q6P2',
        'G1Q7',
        'G1Q8',
        'G1Q8P2',
        'G1Q9',
        'G1Q10',
        //2ND GROUP
        'G2Q1',
        'G2Q2',
        'G2Q3',
        'G2Q4',
        'G2Q5',
        'G2Q6',
        'G2Q7',
        'G2Q8',
        'G2Q9',
        'G2Q10',
        'empid',
        'created_by'
    ];

    public $timestamps = true;
}
