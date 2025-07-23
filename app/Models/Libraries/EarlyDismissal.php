<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EarlyDismissal extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'lbEarlyDismiss';

    protected $primaryKey = 'recordno';

    protected $fillable = [
        'dateDismiss',
        'branch',
        'reason',
        'addedby',
        'removedby',
        'hoursRequired',
        'status',
        'posted',
    ];

    public $timestamps = false;
}
