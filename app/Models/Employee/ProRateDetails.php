<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProRateDetails extends Model
{
    use HasFactory;
    protected $table = 'tProRate_details';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'headuid',

        'paymonth',
        'payyear',
        'absences',
        'suspensions',
        'lates',
        'nightdiff',
        'undertime',
    ];

    public $timestamps = true;
}
