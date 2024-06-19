<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingAndEval extends Model
{
    use HasFactory;
    protected $table = 'table_training_and_eval_head';
    protected $primaryKey = "event_id";
    protected $fillable = [
        'event_name',
        'event_date_time',
        'Trainor',
        'Branches',
        'speaker',
        'speaker_designation',
        'type_of_event',
        'location',
        'meeting_id',
        'meeting_password',
        'status',
    ];

    public $timestamps = true;
}
