<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SssMpf extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'lbSSSMpf';
    protected $fillable =
    [
        'range1',
        'range2',
        'er',
        'ee',
        'total',
        'effectivitydate',
    ];
}
