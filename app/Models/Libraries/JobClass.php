<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobClass extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbJobClass';
    protected $primaryKey = "uid";
    protected $fillable = [
        'job_classification',
    ];

    public $timestamps = false;
}
