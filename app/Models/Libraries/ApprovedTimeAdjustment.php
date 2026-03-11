<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedTimeAdjustment extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tDtrAdj';
    protected $primaryKey = 'adjno';

    public $timestamps = false;
}
