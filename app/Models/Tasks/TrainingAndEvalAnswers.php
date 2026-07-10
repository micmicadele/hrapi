<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingAndEvalAnswers extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_training_and_eval_evaluation';
    protected $primaryKey = "id";
    protected $fillable = [
        'training_body_id',
        'question_head_id',
        'question_body_id',
        'answer',
    ];

    public $timestamps = true;
}
