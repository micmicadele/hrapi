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
        Schema::create('tbl_staff_scheduling_body', function (Blueprint $table) {
            $table->id();
            $table->string('head_id');
            $table->string('EmpID');
            $table->string('in1')->nullable();
            $table->string('out1')->nullable();
            $table->string('in2')->nullable();
            $table->string('out2')->nullable();
            $table->string('rd')->nullable();
            $table->string('is_next_day')->default('false');
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_staff_scheduling_body');
    }
};
