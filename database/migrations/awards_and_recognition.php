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
        Schema::create('tAwardsAndRecognition', function (Blueprint $table) {
            $table->id('uid');
            $table->string('EmpID')->nullable();
            $table->string('Awards')->nullable();
            $table->date('Date')->nullable();
            $table->string('remarks')->nullable();
            $table->string('lastupdated')->nullable();
            $table->string('lastupdatedon')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
