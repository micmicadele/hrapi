<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMLoanHist extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tSMLoanHist';
}
