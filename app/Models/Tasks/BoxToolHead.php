<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BoxToolHead extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tBoxToolHead';

    protected $fillable = [
        'empid',
        'evaluee',
        'evaluator',
        'year',
        'period',
        'date_posted',
        'status',
        'created_by'
    ];

    public $timestamps = true;
}
