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
        Schema::create('tBoxToolEval', function (Blueprint $table) {
            $table->id();
            $table->integer('posted')->default(0);
            $table->bigInteger('box_tool_head_id');
            $table->integer('G1Q1')->default(0);
            $table->integer('G1Q2')->default(0);
            $table->integer('G1Q3')->default(0);
            $table->string('G1Q3P2')->nullable();
            $table->integer('G1Q4')->default(0);
            $table->integer('G1Q5')->default(0);
            $table->integer('G1Q6')->default(0);
            $table->string('G1Q6P2')->nullable();
            $table->integer('G1Q7')->default(0);
            $table->integer('G1Q8')->default(0);
            $table->string('G1Q8P2')->nullable();
            $table->integer('G1Q9')->default(0);
            $table->integer('G1Q10')->default(0);
            $table->integer('G2Q1')->default(0);
            $table->integer('G2Q2')->default(0);
            $table->integer('G2Q3')->default(0);
            $table->integer('G2Q4')->default(0);
            $table->integer('G2Q5')->default(0);
            $table->integer('G2Q6')->default(0);
            $table->integer('G2Q7')->default(0);
            $table->integer('G2Q8')->default(0);
            $table->integer('G2Q9')->default(0);
            $table->integer('G2Q10')->default(0);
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
        Schema::dropIfExists('tBoxToolEval');
    }
};
