<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'lbHolCal';
    protected $primaryKey = 'HCalID';
    protected $fillable =
    [
        'HCalID',
        'holcode1',
        'HolType',
        'HolRate',
        'CalDesc',
        'HMonth',
        'HDay',
        'CalDate',
        'Branch',
        'Notes',
        'UserID',
        'UserDate',
    ];

    public $timestamps = false;
}
