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
        Schema::create('tbl_questionnaire_body', function (Blueprint $table) {
            $table->id();
            $table->string('head_uid');
            $table->integer('category')->default(1);
            $table->string('categoryReference')->nullable();
            $table->integer('order')->default(0);
            $table->string('type')->nullable();
            $table->string('question');
            $table->string('options')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_questionnaire_body');
    }
};
