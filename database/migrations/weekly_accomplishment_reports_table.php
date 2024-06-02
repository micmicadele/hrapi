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
        Schema::create('tbl_war', function (Blueprint $table) {
            $table->id();
            $table->string('EmpID');
            $table->string('Division');
            $table->string('Department');
            $table->date('tr_date');
            $table->string('accomplishment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_war');
    }
};
