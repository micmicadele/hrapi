<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbPositn';
    protected $primaryKey = "PosID";
    protected $fillable = [
        'PosID',
        'Positn',
        'job_classification'
    ];

    public $timestamps = false;
}
