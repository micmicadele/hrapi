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
        Schema::create('tbl_staff_scheduling', function (Blueprint $table) {
            $table->id('schedule_id');
            $table->string('title');
            $table->string('division');
            $table->date('period_from');
            $table->date('period_to');
            $table->integer('status')->default(0);
            $table->string('approver')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_staff_scheduling');
    }
};
