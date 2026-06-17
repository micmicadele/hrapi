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
        Schema::create('table_crd_edit_approval', function (Blueprint $table) {
            $table->id();
            $table->string('EmpID');
            $table->string('RecordNo');
            $table->integer('OldTimeID');
            $table->integer('NewTimeID');
            $table->integer('status')->default(0); //0-pending, 1-approved, 2-denied
            $table->string('forwardto');
            $table->string('reason')->nullable();
            $table->string('EncodedBy');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_crd_edit_approval');
    }
};
