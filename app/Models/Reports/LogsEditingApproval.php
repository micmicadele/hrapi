<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogsEditingApproval extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'hr_tbl_log_edit_approval';
    protected $primaryKey = 'uid';

    protected $fillable = [
        "forediting",
        "requested_by",
        "approved_by",
        "forwarded_to",
        "status",
    ];

    public $timestamps = true;
}
