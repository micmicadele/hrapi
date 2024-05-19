<?php

namespace App\Models\Tasks\Skeletal;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkeletalSchedBody extends Model
{
    use HasFactory;

    protected $table = 'tSkeletalbody';
    protected $fillable = [
        "Head",
        "BrCode",
        "Name",
        "Position",
        "Holdate",
        "Empid",
    ];

    public $timestamps = false;
}
