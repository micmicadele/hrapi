<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['presentAddressPhoto', 'provincialAddressPhoto'] as $column) {
            DB::connection('sqlsrv')->statement("ALTER TABLE tCfdEnrollment ALTER COLUMN [{$column}] NVARCHAR(2000) NULL");
        }
    }

    public function down(): void
    {
        // Keep the expanded columns to avoid truncating saved photo lists.
    }
};
