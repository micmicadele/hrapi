<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BonusPayroll extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tBonus';
    protected $fillable =
    [
        'EmpId',
        'Wname',
        'Division',
        'Department',
        'Positn',
        'dHired',
        'BPay',
        'n100',
        'n75',
        'n50',
        'Gross',
        'Net',
        'PMonth',
        'PYear',
        'LevelId',
        'PayFreq',
        'AcctCode',
        'PayCo',
        'SusDays',
        'SusAmt',
        'AbsDays',
        'AbsAmt',
        'NewDays',
        'NewAmt',
        'Remarks',
        'ktfloan',
        'category',
        'spay',
        'adjust',
    ];

    public $timestamps = false;
}
