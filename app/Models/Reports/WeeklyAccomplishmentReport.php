<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyAccomplishmentReport extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tbl_war';
    protected $primaryKey = 'id';

    protected $fillable = [
        'EmpID',
        'Division',
        'Department',
        'tr_date',
        'accomplishment',
    ];

    public $timestamps = true;
}
