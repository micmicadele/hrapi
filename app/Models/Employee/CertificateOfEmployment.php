<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CertificateOfEmployment extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tCoe';
    protected $primaryKey = "id";
    protected $fillable = [
        'empId',
        'reason',
        'type',
        'status',
        'remarks',
        'approvedBy',
        'addedBy',
    ];

    public $timestamps = false;
}
