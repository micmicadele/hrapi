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
            ->create('tbl_non_reporting_employees', function (Blueprint $table) {
                $table->id('uid');
                $table->string('empid');
                $table->date('periodFrom');
                $table->date('periodTo');
                $table->string('remarks');
                $table->integer('type')->default(0);  // 0 No Contact yet, Contacted - No Response, Leave in Progress (For Filing) // 4 AWOL Candidate
                $table->date('last_log');
                $table->float('days_absent')->default(0);
                $table->string('requested_by');
                $table->string('approved_by')->nullable();
                $table->string('forwarded_to')->nullable();
                $table->integer('status')->default(0);  // 0 pending, 1 approved, 2 disapproved // 3 cancelled
                $table->timestamps();
            });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('tbl_non_reporting_employees');
    }
};
