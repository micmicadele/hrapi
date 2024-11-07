<?php

namespace App\Models\Tasks\OrgChart;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrgChartCol extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'table_org_chart_cols';
    protected $primaryKey = 'id';
    protected $fillable = [
        'head_uid',
        'row',
        'col',
        'employee_id',
    ];

    public $timestamps = true;
}
