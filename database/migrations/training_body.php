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
            $table->integer('q1')->nullable();
            $table->integer('q2')->nullable();
            $table->integer('q3')->nullable();
            $table->integer('q4')->nullable();
            $table->integer('q5p1')->nullable();
            $table->integer('q5p2')->nullable();
            $table->integer('q5p3')->nullable();
            $table->integer('q5p4')->nullable();
            $table->integer('q5p5')->nullable();
            $table->integer('q5p6')->nullable();
            $table->string('q6')->nullable();
            $table->string('q7')->nullable();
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
