<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EditCRDApproval extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'table_crd_edit_approval';
    protected $primaryKey = 'id';

    protected $fillable = [
        "EmpID",
        "RecordNo",
        "OldTimeID",
        "NewTimeID",
        "status",
        "reason",
        "EncodedBy",
        'forwardto',
    ];

    public $timestamps = true;
}
