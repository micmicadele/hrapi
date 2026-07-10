<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sss extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lbSSS';
    protected $fillable =
    [
        'salbr',
        'range1',
        'range2',
        'msc',
        'ercon',
        'eecon',
        'premtotal',
        'erec',
        'contotal',
        'userid',
        'userdate',
    ];
}
