<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FaceRecogRawLogs extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'fr_dtr_rawlogs';
}
