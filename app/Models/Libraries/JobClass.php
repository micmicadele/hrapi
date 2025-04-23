<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobClass extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbJobClass';
    protected $primaryKey = "job_classification";
    protected $fillable = [
        'job_classification',
    ];

    protected $casts =
    [
        'job_classification' => 'string',
    ];

    public $timestamps = false;
}
