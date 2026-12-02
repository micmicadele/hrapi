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
        Schema::create('tbl_parental_leave_sharing', function (Blueprint $table) {
            $table->id('UniqueID');
            $table->string('employee_id');
            $table->string('employee_partner_id');
            $table->float('leave_days_shared')->default(0);
            $table->integer('year')->nullable();
            $table->integer('status')->default(0); // 0 = pending, 1 = approved, 2 = rejected
            $table->string('remarks')->nullable();
            $table->string('forward_to')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_parental_leave_sharing');
    }
};
