<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingAndEval extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_training_and_eval_head';
    protected $primaryKey = "event_id";
    protected $fillable = [
        'event_name',
        'event_date_time',
        'event_date_time_end',
        'Trainor',
        'Branches',
        'speaker',
        'speaker_designation',
        'questionnaire_id',
        'type_of_event',
        'location',
        'meeting_id',
        'meeting_password',
        'status',
    ];

    public $timestamps = true;
}
