<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedOBL extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tLBT_ObLunch';
}
