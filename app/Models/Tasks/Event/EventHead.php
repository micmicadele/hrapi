<?php

namespace App\Models\Tasks\Event;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventHead extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_event_head';
    protected $primaryKey = "event_id";
    protected $fillable = [
        'event_name',
        'event_date_time',
        'event_date_time_end',
        'location',
        'questionnaire_id',
        'select_attendees',
        'status',
    ];

    public $timestamps = true;
}
