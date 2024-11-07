<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TKRemarks extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'lbdateAdj';
    protected $primaryKey = 'empid';

    protected $fillable =
    [
        'dateModified',
        'empid',
        'remarks',
        'trdate',
    ];

    public $timestamps = false;
}
