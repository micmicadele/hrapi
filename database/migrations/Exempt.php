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
        Schema::create('tLBT_ELexempt', function (Blueprint $table) {
            $table->id();
            $table->string('reason')->nullable();
            $table->string('divisions')->default('All');
            $table->date('fromDate')->nullable();
            $table->date('toDate')->nullable();
            $table->integer('status')->default(0); // 0 = active, 1 = cancelled
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tLBT_ELexempt');
    }
};
