<?php

namespace App\Models\Tasks\Event;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_event_body';
    protected $primaryKey = "id";
    protected $fillable = [
        'event_id',
        'empid',
        'BrCode',
        'comments',
        'status',
        'with_bond',
    ];

    public $timestamps = true;
}
