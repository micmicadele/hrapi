<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OTDetails extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tOTdetails';
    protected $fillable =
    [
        'empid',
        'under_8',
        'excess_8',
        'ot_code',
        'ov_desc',
        'pyear',
        'pmonth',
        'division',
        'amount_8',
        'amount_excess_8',
        'total_minutes',
    ];
    public $timestamps = false;
}
