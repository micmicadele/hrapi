<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ViolationPenalty extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbPenalty';
    protected $primaryKey = "uniqueid";

    protected $fillable = [
        'vid',
        'svid',
        'ordinal',
        'penalty',
        'remarks',
    ];

    public $timestamps = false;
}
