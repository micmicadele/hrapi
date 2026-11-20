<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WAIRBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tbl_wair_body';
    protected $primaryKey = 'uid';
    protected $fillable =
    [
        'head_id',
        'name',
        'age',
        'civil_status',
        'address',
        'dependents',
        'sex',
        'occupation',
        'employment_status',
        'avg_weekly_wage',
        'length_of_service',
        'years_of_experience',
        'hours_worked_per_day',
        'hours_worked_per_week',
        'reportable_illness',
        'date_of_illness',
        'date_returned_to_work_due_to_illness',
        'days_lost_due_to_illness',
        'days_charged_due_to_illness',
        'extent_of_disability',
        'nature_of_injury',
        'part_of_body_affected',
        'date_of_accident',
        'date_returned_to_work_due_to_disability',
        'days_lost_due_to_disability',
        'days_charged_due_to_disability',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public $timestamps = true;
}
