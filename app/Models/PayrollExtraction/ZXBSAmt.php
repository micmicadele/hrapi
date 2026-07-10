<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ZXBSAmt extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'zxBSAmt';
    protected $primaryKey = 'EmpID';

    protected $fillable =
    [
        'EmpID',
        'BSAmt',
        'ECOLA',
        'AllowT',
        'TShield',
        'GPTD',
        'GROSS',
        'WTTD',
        'DWTTD',
        'UserID',
        'UserDate',
        'effectivity',
    ];

    public $timestamps = false;
}
