<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProRateOvertime extends Model
{
    use HasFactory;

    protected $table = 'tProRate_overtime';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'headuid',
        'paymonth',
        'payyear',
        'less8',
        'greater8',
        'otcode',
    ];

    public $timestamps = true;
}
