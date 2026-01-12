<?php

namespace App\Models\Other;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryTracker extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tbl_history_actions';

    protected $fillable =
    [
        'empid',
        'employee',
        'program_name',
        'action_type',
        'dateandtime',
    ];

    public $timestamps = false;
}
