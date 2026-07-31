<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManpowerRequest extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tmrf';
    protected $primaryKey = "rsno";
    protected $fillable = [
        'PosID',
        'brcode',
        'branch',
        'reqbrcode',
        'rsno',
        'rsdate',
        'department',
        'position',
        'purpose',
        'nature',
        'age1',
        'age2',
        'gender',
        'noofpersonnel',
        'salary1',
        'salary2',
        'academic',
        'workexp',
        'contractual',
        'replace',
        'requestby',
        'chkby',
        'chkby1',
        'recapp',
        'approveby',
        'levelID',
        'status',
        'requested_empid',
        'active'
    ];

    public $timestamps = false;
}
