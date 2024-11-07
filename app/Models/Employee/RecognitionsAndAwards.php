<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecognitionsAndAwards extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tAwardsAndRecognition';
    protected $primaryKey ='uid';

    protected $fillable = [
        'EmpID',
        'Awards',
        'Date',
        'remarks',
        'lastupdated',
        'lastupdatedon',
    ];

    public $timestamps = true;
}
