<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdjustmentDetails extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tAdjDetail';

    protected $fillable = [
        "AdjID",
        "EmpID",
        "Approver",
        "Trdate",
        "ApprLevel",
        "noted",
        "HrId",
    ];

    public $timestamps = false;
}
