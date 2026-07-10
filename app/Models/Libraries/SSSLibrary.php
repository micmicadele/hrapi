<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SSSLibrary extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'lbSSS';
    protected $primaryKey ='SConID';

    protected $fillable = [
        'SalBr',
        'Range1',
        'Range2',
        'MSC',
        'ERCon',
        'EECon',
        'PremTotal',
        'ERec',
        'ConTotal',
        'UserID',
        'UserDate',
    ];

    public $timestamps = false;
}
