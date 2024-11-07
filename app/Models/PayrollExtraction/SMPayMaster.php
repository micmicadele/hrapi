<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMPayMaster extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tSMPayMaster';
    protected $fillable =
    [
        'empid',
        'payco',
        'division',
        'drate',
        'shield',
        'dw',
        'sl',
        'vl',
        'bl',
        'pl',
        'lateamt',
        'late',
        'ut',
        'hol',
        'nd',
        'ot',
        'advance',
        'adjust',
        'ktfequity',
        'ktf_investor',
        'otherinc',
        'gross',
        'tax',
        'ssscont',
        'medcont',
        'hdmfcont',
        'ktfequity',
        'ktfloan',
        'flife',
        'fcare',
        'figlic',
        'epi',
        'csbi',
        'keyfin',
        'egmpc',
        'otherded',
        'hdmfloan',
        'sssloan',
        'nhmfc',
        'totalded',
        'allow',
        'otherallow',
        'vlleft',
        'slleft',
        'startperiod',
        'endperiod',
        'gptd',
        'wttd',
        'posted',
        'remarks',
        'cfund',
        'pmonth',
        'pyear',
        'holprem',
        'sssmpf',
        'netpay',
        'stat',
        'account_code',
        'incentive',
    ];

    public $timestamps = false;
}
