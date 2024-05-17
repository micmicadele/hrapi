<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ViolationTypes extends Model
{
    use HasFactory;
    protected $table = 'lbViolationType';
    protected $primaryKey = "vid";

    protected $fillable = [
        'vtype',
        'remarks',
    ];

    public $timestamps = false;
}
