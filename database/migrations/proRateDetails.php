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
        Schema::create('tProRate_details', function (Blueprint $table) {
            $table->id('uid');
            $table->string('headuid');
            $table->string('paymonth');
            $table->string('payyear');
            $table->float('absences')->default(0);
            $table->float('suspensions')->default(0);
            $table->float('lates')->default(0);
            $table->float('nightdiff')->default(0);
            $table->float('undertime')->default(0);
            $table->timestamps();
        });

        Schema::create('tProRate_overtime', function (Blueprint $table) {
            $table->id('uid');
            $table->string('headuid');
            $table->string('paymonth');
            $table->string('payyear');
            $table->float('less8')->default(0);
            $table->float('greater8')->default(0);
            $table->integer('otcode')->default(0);
            $table->timestamps();
        });

        Schema::create('tProRate_salary', function (Blueprint $table) {
            $table->id('uid');
            $table->string('headuid');
            $table->string('paymonth');
            $table->string('payyear');
            $table->float('particulars')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tProRate_details');
        Schema::dropIfExists('tProRate_overtime');
        Schema::dropIfExists('tProRate_salary');
    }
};
