<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TDTRBranch extends Model
{
    use HasFactory;

    protected $table = 'tDtrBranch';
    protected $fillable = 
    ["empid", "trdate", "timeid"];

    public $timestamps = false;
}
