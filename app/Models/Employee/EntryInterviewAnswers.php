<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntryInterviewAnswers extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'entry_interview_answers';
    protected $primaryKey = "id";
    protected $fillable = [
        'empid',
        'entry_interview_head_id',
        'Q1',
        'Q2',
        'Q3',
        'Q4',
        'Q5',
        'Q6',
        'Q7',
        'Q8',
        'Q9',
        'Q10',
    ];

    public $timestamps = true;
}
