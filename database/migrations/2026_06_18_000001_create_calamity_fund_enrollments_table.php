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
        Schema::connection('sqlsrv')
            ->create('tCfdEnrollment', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empId');
                $table->string('presentAddress', 800);
                $table->string('provincialAddress', 800);
                $table->string('presentAddressPhoto')->nullable();
                $table->string('provincialAddressPhoto')->nullable();
                $table->unsignedBigInteger('addedBy')->nullable();
                $table->unsignedBigInteger('approved')->default(350);
                $table->integer('status')->default(0);
                $table->timestamps();
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('tCfdEnrollment');
    }
};
