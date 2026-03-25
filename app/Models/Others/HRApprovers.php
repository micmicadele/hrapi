<?php

namespace App\Models\Others;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HRApprovers extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbHrApprover';

    protected $fillable = [
        'Empid',
        'payfreq',
        'division',
    ];

    public $timestamps =  false;
}
