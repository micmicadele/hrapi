<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntryInterview extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tbl_entry_interview';
    protected $primaryKey = "id";
    protected $fillable = [
        'empId',
        'status',
        'date_answered',
        'language',
        'interview_status',
        'interview_date_time',
        'zoom_link',
    ];

    public $timestamps = true;
}
