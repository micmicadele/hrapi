<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')
            ->create('tLBT_LeaveEditApproval', function (Blueprint $table) {
                $table->id('RecordNo');
                $table->string('empid');
                $table->float('slearned')->default(0);
                $table->float('slbalance')->default(0);
                $table->float('slused')->default(0);
                $table->float('vlearned')->default(0);
                $table->float('vlbalance')->default(0);
                $table->float('vlused')->default(0);
                $table->string('comments');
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
        Schema::connection('sqlsrv')->dropIfExists('tLBT_LeaveEditApproval');
    }
};
