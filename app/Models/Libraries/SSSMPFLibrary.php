<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SSSMPFLibrary extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'lbSSSMPF';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'range1',
        'range2',
        'er',
        'ee',
        'total',
        'effectivity',
    ];

    public $timestamps = false;
}
