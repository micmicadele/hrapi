<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkSuspension extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'lbWorkSuspended';
    protected $primaryKey = 'recordno';

    protected $fillable = [
        'dateSuspend',
        'branch',
        'reason',
        'addedby',
        'removedby',
        'status',
        'posted',
        'from',
        'to',
    ];

    public $timestamps = false;
}
