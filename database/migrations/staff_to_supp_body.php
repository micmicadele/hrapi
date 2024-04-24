<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tStaffToSupEval', function (Blueprint $table) {
            $table->id();
            $table->integer('posted')->default(0);
            $table->bigInteger('staff_to_sup_head_id');

            $table->integer('G1Q1')->default(0);
            $table->integer('G1Q2')->default(0);
            $table->integer('G1Q3')->default(0);
            $table->integer('G1Q4')->default(0);
            $table->integer('G1Q5')->default(0);

            $table->integer('G2Q1')->default(0);
            $table->integer('G2Q2')->default(0);
            $table->integer('G2Q3')->default(0);
            $table->integer('G2Q4')->default(0);

            $table->integer('G3Q1')->default(0);
            $table->integer('G3Q2')->default(0);
            $table->integer('G3Q3')->default(0);
            $table->integer('G3Q4')->default(0);
            $table->integer('G3Q5')->default(0);
            $table->integer('G3Q6')->default(0);

            $table->integer('G4Q1')->default(0);
            $table->integer('G4Q2')->default(0);
            $table->integer('G4Q3')->default(0);
            $table->integer('G4Q4')->default(0);

            $table->integer('G5Q1')->default(0);
            $table->integer('G5Q2')->default(0);
            $table->integer('G5Q3')->default(0);
            $table->integer('G5Q4')->default(0);
            $table->integer('G5Q5')->default(0);
            $table->integer('G5Q6')->default(0);

            $table->string('empid');
            $table->string('created_by');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tStaffToSupEval');
    }
};
