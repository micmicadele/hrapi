<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsuranceLibrary extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lbInsurance';
}
