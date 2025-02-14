<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnnualPhysicalExam extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'tApe';

    protected $fillable = [
        'empId',
        'year',
        'clinical',
        'medical',
        'dateApe',
        'dateFollowUp',
        'addedBy',
        'status',
        'followUpClinical',
        'followUpMedical',
        'deadlineMedical',
        'clinicalRecommendations',
        'followUpRecommendations',
    ];

    public $timestamps = false;
}
