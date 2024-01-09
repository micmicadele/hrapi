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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('EmpID')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->integer('transaction_type')->nullable(); // --specify
            $table->string('remarks')->nullable();
            $table->integer('status')->default(0); //if 1 = seen
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
