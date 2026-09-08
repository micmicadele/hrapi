<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogsEncoders extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lib_log_encoders';
    protected $primaryKey = 'id';

    protected $fillable = [
        'encoder',
        'manager_id',
        'status',
    ];

    public $timestamps = true;
}
