<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveHist extends Model
{
    use HasFactory;

    protected $table = 'tLBT_LvHist';

    public $timestamps = false;
}
