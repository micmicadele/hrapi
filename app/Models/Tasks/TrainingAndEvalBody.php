<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingAndEvalBody extends Model
{
    use HasFactory;
    protected $table = 'table_training_and_eval_body';
    protected $primaryKey = "id";
    protected $fillable = [
        'event_id',
        'empid',
        'BrCode',
        'q1',
        'q2',
        'q3',
        'q4',
        'q5p1',
        'q5p2',
        'q5p3',
        'q5p4',
        'q5p5',
        'q5p6',
        'q6',
        'q7',
        'status',
    ];

    public $timestamps = true;
}
