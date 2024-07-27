<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkSuspension extends Model
{
    use HasFactory;
    protected $table = 'lbWorkSuspended';

    protected $fillable = [];

    public $timestamps = false;
}
