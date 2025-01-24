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
        Schema::create('tbl_finalization_requests', function (Blueprint $table) {
            $table->id('id');
            $table->string('pay_month');
            $table->string('pay_year');
            $table->string('pay_freq');
            $table->string('division');
            $table->string('approver')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_finalization_requests');
    }
};
