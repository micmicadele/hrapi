<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxTableLibrary extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lbTaxTable';
}
