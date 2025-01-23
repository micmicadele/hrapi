<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveHistory extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'hr_tbl_leavehist';
    protected $primaryKey = 'empid';

    protected $fillable = [
        'empid',
        'slbalance',
        'vlbalance',
        'vlearned',
        'slused',
        'vlused',
        'slearned',
        'remarks',
        'nyear',
    ];

    public $timestamps = false;
}
