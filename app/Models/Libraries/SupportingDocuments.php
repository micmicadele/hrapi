<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportingDocuments extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tLBT_LvDocs';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'EmpId',
        'LvType',
        'DocNo',
        'Receivedby',
        'Receivedpos',
        'Posted',
        'FiledOn',
        'RecordNo',
        'DateEncoded',
        'ValidUntil',
        'Remarks',
        'documentAttached',
        'FilingPeriod',
    ];

    public $timestamps = false;
}
