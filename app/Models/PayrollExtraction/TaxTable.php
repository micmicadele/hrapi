<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxTable extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lbTaxtable';
    protected $fillable =
    [
        'empid',
        'wtax',
        'estat',
    ];
}
