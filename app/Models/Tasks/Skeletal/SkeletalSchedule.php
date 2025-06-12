<?php

namespace App\Models\Tasks\Skeletal;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkeletalSchedule extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tSkeletalhead';
    protected $primaryKey = "uid";
    protected $fillable = [
        'uid',
        "BrCode",
        "headuid",
        "Holiday",
        "Holdate",
        "Holtype",
        "Noemp",
        "Noduty",
        "Percentduty",
        "Special",
        "Nointerment",
        "Nointermentnxt",
        "Nocremate",
        "Norent",
        "Prepby",
        "Prepdate",
        "Approvedby",
        "Approveid",
        "Notedby",
        "Notedid",
        "Forwardto",
        "Posted",
    ];

    public $timestamps = false;
}
