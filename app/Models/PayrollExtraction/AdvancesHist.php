<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesHist extends Model
{
    use HasFactory;
    protected $table = 'tAdvancesHist';
    protected $fillable = 
    [
        'empid',
        'Ma',
        'Previous',
        'MaPay',
        'PrevPay',
        'pmonth',
        'pyear',
        'remarks',
    ];
}
