<?php

namespace App\Models\Tasks\OrgChart;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrgChartRow extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'table_org_chart_rows';
    protected $primaryKey = 'id';
    protected $fillable = [
        'head_uid',
        'row',
        'title',
    ];

    public $timestamps = true;
}
