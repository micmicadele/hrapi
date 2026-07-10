<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingBond extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tSemAttend';

    protected $primaryKey = 'uid';

    protected $fillable = [
        'uid',
        'EmpID',
        'SemDateFrom',
        'SemDateTo',
        'Subject',
        'SemTitle',
        'Address',
        'Trainingcenter',
        'Remarks',
        'Speaker',
        'StartBond',
        'EndBond',
        'Reportdate',
        'Amount',
        'Status',
        'lastupdated',
        'lastupdatedon',
        'subject',
        'copy',
        'deleted',
        'IDPres',
        'IDNum',
    ];

    public $timestamps = false;
}
