<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tbl_wair_head', function (Blueprint $table) {
            $table->id('uid');
            $table->string('safety_officer')->nullable();
            $table->string('representative')->nullable();
            $table->date('date_of_incident')->nullable();
            $table->string('establishment')->nullable();
            $table->string('address')->default('Not Provided');
            $table->string('nature_of_business')->nullable();
            $table->string('name_of_employer')->nullable();
            $table->string('nationality')->nullable();
            $table->integer('no_of_male_employees')->default(0);
            $table->integer('no_of_female_employees')->default(0);
            $table->string('agency_involved')->default('Not Provided');
            $table->string('agency_part_involved')->default('Not Provided');
            $table->string('accident_type')->default('Not Provided');
            $table->string('unsafe_condition')->default('Not Provided');
            $table->string('unsafe_act')->default('Not Provided');
            $table->string('contributing_factor')->default('Not Provided');
            $table->string('preventive_measures')->default('Not Provided');
            $table->string('protective_equipment')->default('Not Provided');
            $table->boolean('protective_equipment_is_used')->default(false);
            $table->string('control_measures_engineering')->default('Not Provided');
            $table->string('control_measures_administrative')->default('Not Provided');
            $table->string('control_measures_others')->default('Not Provided');
            $table->decimal('control_measures_cost_engineering', 10, 2)->default(0);
            $table->decimal('control_measures_cost_administrative', 10, 2)->default(0);
            $table->decimal('control_measures_cost_others', 10, 2)->default(0);
            $table->decimal('compensation', 10, 2)->default(0);
            $table->decimal('medical_and_hospitalization', 10, 2)->default(0);
            $table->decimal('burial_expenses', 10, 2)->default(0);
            $table->integer('time_lost_on_day_of_accident_hours')->default(0);
            $table->integer('time_lost_on_day_of_accident_mins')->default(0);
            $table->integer('time_lost_on_subsequent_days_hours')->default(0);
            $table->integer('time_lost_on_subsequent_days_mins')->default(0);
            $table->integer('time_on_light_work_percentage')->default(0);
            $table->integer('time_on_light_work_days')->default(0);
            $table->string('damage_on_machinery')->default('Not Provided');
            $table->decimal('cost_of_repair', 10, 2)->default(0);
            $table->integer('lost_production')->default(0);
            $table->decimal('lost_production_cost', 10, 2)->default(0);
            $table->string('damage_to_materials')->default('Not Provided');
            $table->decimal('cost_of_materials', 10, 2)->default(0);
            $table->integer('lost_production_materials')->default(0);
            $table->decimal('lost_production_materials_cost', 10, 2)->default(0);
            $table->string('damage_to_equipment')->default('Not Provided');
            $table->decimal('cost_of_equipment', 10, 2)->default(0);
            $table->integer('lost_production_equipment')->default(0);
            $table->decimal('lost_production_equipment_cost', 10, 2)->default(0);
            $table->integer('status')->default(0);
            $table->string('created_by')->default('Automated');
            $table->string('updated_by')->default('Automated');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_wair_head');
    }
};
