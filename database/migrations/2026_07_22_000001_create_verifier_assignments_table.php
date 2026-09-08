<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->create('tblVerifierAssignments', function (Blueprint $table) {
            $table->id();
            $table->string('module', 100);
            $table->string('action', 100);
            $table->unsignedBigInteger('empid');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['module', 'action', 'active']);
        });

        DB::connection('sqlsrv')->table('tblVerifierAssignments')->insert([
            'module' => 'calamity_fund_enrollment',
            'action' => 'verification',
            'empid' => 1521,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('tblVerifierAssignments');
    }
};