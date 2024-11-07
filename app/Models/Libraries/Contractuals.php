<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contractuals extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $connection = 'sqlsrv';
    protected $table = 'tContractual';

    protected $primaryKey  = 'empid';

    protected $fillable = [
        'empid',
        'fullname',
        'birthdate',
        'added_on',
        'updated_on',
        'type',
    ];

    public $timestamps = false;
}
