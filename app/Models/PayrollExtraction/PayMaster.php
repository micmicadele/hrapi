<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayMaster extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tPayMaster';
    protected $fillable =
    [
        'empid',
        'levelid',
        'timeid',
        'payco',
        'wname',
        'division',
        'department',
        'positn',
        'pmonth',
        'pyear',
        'drate',
        'gptd',
        'wttd',
        'bpay',
        'ecola',
        'allowt',
        'ot',
        'ut',
        'late',
        'absent',
        'hol',
        'nd',
        'sus',
        'advances',
        'insurance',
        'loan',
        'ktfequity',
        'adjtax',
        'adjnotax',
        'taxid',
        'wtax',
        'sssprem',
        'phealth',
        'pagprem',
        'net',
        'fpay',
        'spay',
        'deduc',
        'commute',
        'tshield',
        'gross',
        'esssstat',
        'sssno',
        'polno',
        'tin',
        'pagid',
        'pagclno',
        'vl',
        'sl',
        'begweek',
        'endweek',
        'account',
        'dhired',
        'trate',
        'cfund',
        'holprem',
        'sssmpf',
        'PayFreq',
    ];

    public $timestamps = false;
}
