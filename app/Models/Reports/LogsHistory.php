<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogsHistory extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'hr_tbl_log_history';
    protected $primaryKey = 'uid';

    protected $fillable = [
        "empid",
        "trdate",
        "in1",
        "out1",
        "in2",
        "out2",
        "status",
    ];

    public $timestamps = true;
}
