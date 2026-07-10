<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcknowledgementLetter extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tAl';
    protected $primaryKey = 'empId';
    protected $fillable = [
        'empId',
        'type',
        'meetingId',
        'interviewDateTime',
        'interviewer',
        'clearance',
        'addedBy',
        'date_added',
    ];

    public $timestamps = false;
}
