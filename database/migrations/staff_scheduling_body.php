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
        Schema::create('staff_scheduling_body', function (Blueprint $table) {
            $table->id();
            $table->string('head_id');
            $table->string('EmpID');
            $table->integer('mondayID')->default(0);
            $table->integer('tuesdayID')->default(0);
            $table->integer('wednesdayID')->default(0);
            $table->integer('thursdayID')->default(0);
            $table->integer('fridayID')->default(0);
            $table->integer('saturdayID')->default(0);
            $table->integer('sundayID')->default(0);
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_scheduling_body');
    }
};
