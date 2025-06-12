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
        Schema::create('tbl_wair_body', function (Blueprint $table) {
            $table->id('uid');
            $table->foreignId('head_id')->constrained('tbl_wair_head', 'uid');
            $table->string('name');
            $table->integer('age');
            $table->string('civil_status')->default('Not Indicated');
            $table->string('address');
            $table->integer('dependents')->default(0);
            $table->string('sex')->default('Not Indicated');
            $table->string('occupation')->default('Not Indicated');
            $table->string('employment_status')->default('Not Indicated');
            $table->decimal('avg_weekly_wage', 10, 2)->default(0);
            $table->integer('length_of_service')->default(0);
            $table->integer('years_of_experience')->default(0);
            $table->integer('hours_worked_per_day')->default(0);
            $table->integer('hours_worked_per_week')->default(0);
            $table->string('reportable_illness')->default('Not Indicated');
            $table->date('date_of_illness')->nullable();
            $table->date('date_returned_to_work_due_to_illness')->nullable();
            $table->integer('days_lost_due_to_illness')->default(0);
            $table->integer('days_charged_due_to_illness')->default(0);
            $table->string('extent_of_disability')->default('Not Indicated');
            $table->string('nature_of_injury')->default('Not Indicated');
            $table->string('part_of_body_affected')->default('Not Indicated');
            $table->date('date_of_accident')->nullable();
            $table->date('date_returned_to_work_due_to_disability')->nullable();
            $table->integer('days_lost_due_to_disability')->default(0);
            $table->integer('days_charged_due_to_disability')->default(0);
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_wair_body');
    }
};
