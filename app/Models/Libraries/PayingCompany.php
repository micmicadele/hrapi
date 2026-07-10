<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayingCompany extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'lbPayCo';
    protected $primaryKey = 'ID';
    protected $fillable = [
        'ID',
        'PayCo',
    ];

    public $timestamps = false;
}
