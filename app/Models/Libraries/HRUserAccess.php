<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HRUserAccess extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tbl_hr_user_access';
    protected $primaryKey = 'id';

    protected $fillable = [
        'empid',
        'divisions',
        'pay_freq',
    ];

    public $timestamps = true;
}
