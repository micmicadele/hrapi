<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyAccomplishmentReportBody extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tbl_war_checklist';
    protected $primaryKey = 'id';

    protected $fillable = [
        'head_id',
        'tr_date',
        'item',
        'status',
    ];

    public $timestamps = true;
}
