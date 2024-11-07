<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingAndEvalBody extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'table_training_and_eval_body';
    protected $primaryKey = "id";
    protected $fillable = [
        'event_id',
        'empid',
        'BrCode',
        'g1q1',
        'g1q2',
        'g1q3',
        'g2q1',
        'g2q2',
        'g2q3',
        'g3q1',
        'g3q2',
        'g3q3',
        'g4q1',
        'g4q2',
        'g4q3',
        'g4q4',
        'g5q1',
        'g5q2',
        'comments',
        'status',
        'with_bond',
    ];

    public $timestamps = true;
}
