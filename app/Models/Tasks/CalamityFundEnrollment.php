<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalamityFundEnrollment extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tCfdEnrollment';

    public $timestamps = true;

    protected $casts = ['previous_details' => 'array'];

    protected $fillable = [
        'request_type',
        'previous_details',
        'empId',
        'presentAddress',
        'provincialAddress',
        'hunit',
        'hstreet',
        'hlot',
        'hbuilding',
        'hsubd',
        'hregion',
        'hprovince',
        'hcity',
        'hbrgy',
        'punit',
        'pstreet',
        'plot',
        'pbuilding',
        'psubd',
        'pregion',
        'pprovince',
        'pcity',
        'pbrgy',
        'presentAddressPhoto',
        'provincialAddressPhoto',
        'addedBy',
        'approved',
        'approved_at',
        'status',
    ];
}
