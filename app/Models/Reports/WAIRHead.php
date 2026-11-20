<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WAIRHead extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tbl_wair_head';
    protected $primaryKey = 'uid';

    protected $fillable =
    [
        'safety_officer',
        'representative',
        'date_of_incident',
        'establishment',
        'address',
        'nature_of_business',
        'name_of_employer',
        'nationality',
        'no_of_male_employees',
        'no_of_female_employees',
        'agency_involved',
        'agency_part_involved',
        'accident_type',
        'unsafe_condition',
        'unsafe_act',
        'contributing_factor',
        'preventive_measures',
        'protective_equipment',
        'protective_equipment_is_used',
        'control_measures_engineering',
        'control_measures_administrative',
        'control_measures_others',
        'control_measures_cost_engineering',
        'control_measures_cost_administrative',
        'control_measures_cost_others',
        'compensation',
        'medical_and_hospitalization',
        'burial_expenses',
        'time_lost_on_day_of_accident_hours',
        'time_lost_on_day_of_accident_mins',
        'time_lost_on_subsequent_days_hours',
        'time_lost_on_subsequent_days_mins',
        'time_on_light_work_percentage',
        'time_on_light_work_days',
        'damage_on_machinery',
        'cost_of_repair',
        'lost_production',
        'lost_production_cost',
        'damage_to_materials',
        'cost_of_materials',
        'lost_production_materials',
        'lost_production_materials_cost',
        'damage_to_equipment',
        'cost_of_equipment',
        'lost_production_equipment',
        'lost_production_equipment_cost',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => 'integer',
        'protective_equipment_is_used' => 'boolean',
    ];

    public $timestamps = true;
}
