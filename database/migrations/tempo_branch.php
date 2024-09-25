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
        Schema::create('tbl_temporary_branch', function (Blueprint $table) {
            $table->id();
            $table->string('EmpID');
            $table->string('Division')->nullable();
            $table->date('From')->nullable();
            $table->date('To')->nullable();
            $table->string('Remarks')->nullable();
            $table->integer('status');
            $table->string('previous_approver')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_temporary_branch');
    }
};
