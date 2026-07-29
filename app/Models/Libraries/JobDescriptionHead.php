<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobDescriptionHead extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'lb_jobDescriptionHead';
    protected $primaryKey = "id";

    protected $fillable = [
        'position_id',
        'brcode',
        'job_class',
        'added_by'
    ];

    public $timestamps = false;
}
