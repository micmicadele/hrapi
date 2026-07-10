<?php

namespace App\Models\Tasks\Skeletal;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkeletalSchedBody extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tSkeletalbody';
    protected $fillable = [
        "Head",
        "BrCode",
        "Name",
        "Position",
        "Holdate",
        "Empid",
        'startot',
        'endot',
    ];

    public $timestamps = false;
}
