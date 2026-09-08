<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->create('tbl_evaluation_delete_requests', function (Blueprint $table) {
            $table->id();
            $table->integer('HeadID');
            $table->integer('EmpID')->nullable();
            $table->string('requested_by');
            $table->date('date_requested');
            $table->string('reason', 500);
            $table->integer('status')->default(0); // 0 pending, 1 approved, 2 denied
            $table->timestamps();

            $table->index(['HeadID', 'status']);
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('tbl_evaluation_delete_requests');
    }
};
