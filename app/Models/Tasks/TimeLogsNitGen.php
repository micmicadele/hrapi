<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeLogsNitGen extends Model
{
    use HasFactory;

    protected $connection = 'nitgen';
    protected $table = 'NGAC_AUTHLOG';

    public $timestamps = false;
}
