<?php

namespace App\Models\Tasks\Event;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventAnswers extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_event_evaluation';
    protected $primaryKey = "id";
    protected $fillable = [
        'event_body_id',
        'question_head_id',
        'question_body_id',
        'answer',
    ];

    public $timestamps = true;
}
