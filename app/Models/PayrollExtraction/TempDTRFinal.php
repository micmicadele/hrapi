<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TempDTRFinal extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tempDtrFinal';
    protected $fillable =
    [
        'empid',
        'in1',
        'out1',
        'in2',
        'out2',
        'trdate',
        'late',
        'ut',
        'otcode',
        'ot',
        'nd',
        'absent',
        'sl',
        'el',
        'vl',
        'bl',
        'pl',
        'ml',
        'ob',
        'wfh',
        'sus',
        'timeid',
        'hol',
        'pmonth',
        'pyear',
        'Remarks',
        'Excused',
        'Notes',
        'total_ot_hrs',
        'holcode',
        'holhours',
        'wsus',
        'slw',
        'status',
        'mcl',
    ];

    public $timestamps = false;
}
