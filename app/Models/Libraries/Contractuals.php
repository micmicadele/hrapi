<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contractuals extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tContractual';

    protected $primaryKey  = 'empid';

    protected $fillable = [
        'empid',
        'fullname',
        'firstname',
        'middlename',
        'lastname',
        'birthdate',
        'contactnumber',
        'email',
        'address',
        'added_on',
        'updated_on',
        'type',
        'is_active',
        'timeschedule',
        'required_hours',
        'allowance',
        'division',
        'department',
        'role',
        'rendered_hours',
    ];

    public $timestamps = true;
}
