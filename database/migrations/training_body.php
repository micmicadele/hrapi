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
        Schema::create('table_training_and_eval_body', function (Blueprint $table) {
            $table->id();
            $table->string('event_id');
            $table->string('empid');
            $table->string('BrCode')->nullable();
            $table->integer('g1q1')->nullable();
            $table->integer('g1q2')->nullable();
            $table->integer('g1q3')->nullable();
            $table->integer('g2q1')->nullable();
            $table->integer('g2q2')->nullable();
            $table->integer('g2q3')->nullable();
            $table->integer('g3q1')->nullable();
            $table->integer('g3q2')->nullable();
            $table->integer('g3q3')->nullable();
            $table->integer('g4q1')->nullable();
            $table->integer('g4q2')->nullable();
            $table->integer('g4q3')->nullable();
            $table->integer('g4q4')->nullable();
            $table->integer('g5q1')->nullable();
            $table->integer('g5q2')->nullable();
            $table->string('comments')->nullable();
            $table->integer('status')->default(0);
            $table->boolean('with_bond')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_training_and_eval_body');
    }
};
