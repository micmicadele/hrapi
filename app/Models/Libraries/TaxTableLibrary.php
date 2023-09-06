<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxTableLibrary extends Model
{
    use HasFactory;
    protected $table = 'lbTaxTable';
}
