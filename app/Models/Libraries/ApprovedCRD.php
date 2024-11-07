<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedCRD extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tLBT_CdrHist';
}
