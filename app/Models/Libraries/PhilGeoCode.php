<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhilGeoCode extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lib_phil_geo_code';
    protected $primaryKey = 'code';

    protected $fillable = [
        'code',
        'name',
        'regionName',
        'islandGroupCode',
        'regionCode',
        'provinceCode',
        'cityCode',
        'type',
    ];


    public $timestamps = false;
}
