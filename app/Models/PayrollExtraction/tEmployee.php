<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tEmployee extends Model
{
    use HasFactory;

    protected $table = 'tEmployee';

    protected $fillable = [
        'PayrollCutoff',
        'payrollinclusion',
    ];

    public $timestamps = false;
}
