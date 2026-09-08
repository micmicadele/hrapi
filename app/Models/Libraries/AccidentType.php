<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccidentType extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'lib_accident_type';
    protected $primaryKey = 'uid';

    protected $fillable = ['code', 'accident_type', 'remarks', 'type'];

    public $timestamps = true;
}
