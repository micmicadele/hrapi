<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('tbl_evaluation_delete_requests', function (Blueprint $table) {
            $table->integer('forwarded_to')->nullable()->after('reason');
            $table->string('approved_by')->nullable()->after('forwarded_to');
            $table->dateTime('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->table('tbl_evaluation_delete_requests', function (Blueprint $table) {
            $table->dropColumn(['forwarded_to', 'approved_by', 'approved_at']);
        });
    }
};
