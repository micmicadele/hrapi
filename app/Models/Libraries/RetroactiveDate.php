<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetroactiveDate extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tblRetroactiveDates';
    protected $primaryKey = "id";
    protected $fillable = [
        'date_from',
        'date_to',
        'until',
        'status',
        'remarks',
    ];

    public $timestamps = true;
}
