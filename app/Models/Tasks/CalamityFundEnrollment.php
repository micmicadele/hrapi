<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalamityFundEnrollment extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tCfdEnrollment';

    protected $fillable = [
        'empId',
        'presentAddress',
        'provincialAddress',
        'presentAddressPhoto',
        'provincialAddressPhoto',
        'addedBy',
        'approved',
        'status',
    ];
}
