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
        Schema::create('tProRate', function (Blueprint $table) {
            $table->id('uid');
            $table->string('EmpID');
            $table->decimal('OldSalary', 18, 2)->default(0);
            $table->decimal('NewSalary', 18, 2)->default(0);
            $table->date('EffectiveDate');
            $table->date('CutoffDate')->default(date('Y-m-d'));
            $table->integer('posted')->default(0); // 0 not 1 is
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tProRate');
    }
};
