<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobDescription extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'lb_jobDescription';
    protected $primaryKey = "id";

    protected $fillable = [
        'position_id',
        'head',
        'type',
        'order',
        'desc',
        'remarks',
        'added_by'
    ];

    public $timestamps = false;
}
