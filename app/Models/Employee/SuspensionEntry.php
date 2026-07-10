<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuspensionEntry extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tLBT_SuspensionHist';
    protected $primaryKey = "UniqueId";

    protected $fillable = [
        "DateFiled",
        'RecordNo',
        "EmpId",
        "susDates",
        "Reason",
        "Approved1",
        "Approved2",
        "Approved3",
        "Approved4",
        "Approved5",
        "FinalStatus",
        "Uploaded",
        "Remarks",
        "Cancelled",
        "appr1date",
        "appr2date",
        "appr3date",
        "appr4date",
        "appr5date",
        "approvernote1",
        "approvernote2",
        "approvernote3",
        "approvernote4",
        "approvernote5",
        "forwardto",
        "filedby",
    ];

    public $timestamps = false;
}
