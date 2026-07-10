<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessTrip extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tFldWork';

    public $timestamps = false;
}
