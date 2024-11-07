<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OTHistory extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tOTHist';
    protected $fillable =
    [
        'empid',
        'ovid',
        'ovdesc',
        'ot',
        'amount',
        'pmonth',
        'pyear',
        'trdate',
    ];
}
