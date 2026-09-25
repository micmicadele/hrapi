<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('tCfdEnrollment', function (Blueprint $table) {
            $table->string('request_type', 20)->default('enrollment');
            $table->text('previous_details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->table('tCfdEnrollment', function (Blueprint $table) {
            $table->dropColumn(['request_type', 'previous_details']);
        });
    }
};
