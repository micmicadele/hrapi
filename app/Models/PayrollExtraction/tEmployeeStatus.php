<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tEmployeeStatus extends Model
{
    use HasFactory;
    protected $table = 'tEmployee_status';

    protected $fillable =
    [
        'posted',
        'postdate',
    ];

    public $timestamps = false;
}
