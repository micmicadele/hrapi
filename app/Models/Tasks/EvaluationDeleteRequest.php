<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationDeleteRequest extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tbl_evaluation_delete_requests';

    protected $fillable = [
        'HeadID',
        'EmpID',
        'requested_by',
        'date_requested',
        'reason',
        'forwarded_to',
        'approved_by',
        'approved_at',
        'status',
    ];

    public $timestamps = true;
}

