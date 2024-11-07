<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedOB extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tFldWork';

    protected $fillable = [
        'ExecArvDate'
    ];

    public $timestamps = false;
}
