<?php

namespace App\Models\Tasks\OrgChart;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrgChartHead extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_organizational_chart';
    protected $primaryKey = 'head_uid';
    protected $fillable = [
        'Department',
        'division',
        'org_name',
        'status',
    ];

    public $timestamps = true;
}
