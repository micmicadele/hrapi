<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('sqlsrv')
            ->table('tbl_evaluation_delete_requests')
            ->where('status', 0)
            ->whereNull('forwarded_to')
            ->update(['forwarded_to' => 350]);
    }

    public function down(): void
    {
        DB::connection('sqlsrv')
            ->table('tbl_evaluation_delete_requests')
            ->where('status', 0)
            ->where('forwarded_to', 350)
            ->update(['forwarded_to' => null]);
    }
};
