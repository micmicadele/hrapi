<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HRTmane extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'hr_tbl_tmane';
    protected $primaryKey = 'id';

    protected $fillable = [
        "ho",
        "branch",
        "pmonth",
        "pyear"
    ];

    public $timestamps = false;
}
