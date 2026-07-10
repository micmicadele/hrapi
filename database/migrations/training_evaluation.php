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
        Schema::create('table_training_and_eval_evaluation', function (Blueprint $table) {
            $table->id();
            $table->string('training_body_id');
            $table->string('question_head_id');
            $table->string('question_body_id');
            $table->string('answer')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_training_and_eval_evaluation');
    }
};
