<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBUsers extends Model
{
    use HasFactory;

    protected $table = 'tLBT_Users';

    protected $primaryKey = 'EmpId';

    public $timestamps = false;
}
