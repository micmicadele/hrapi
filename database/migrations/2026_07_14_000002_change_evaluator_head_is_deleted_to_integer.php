<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('sqlsrv')->hasColumn('tEvaluatorhead', 'is_deleted')) {
            return;
        }

        DB::connection('sqlsrv')->statement("
            UPDATE tEvaluatorhead
            SET is_deleted = 0
            WHERE is_deleted IS NULL
        ");

        $constraints = DB::connection('sqlsrv')->select("
            SELECT dc.name
            FROM sys.default_constraints dc
            INNER JOIN sys.columns c
                ON c.default_object_id = dc.object_id
            INNER JOIN sys.tables t
                ON t.object_id = c.object_id
            WHERE t.name = 'tEvaluatorhead'
                AND c.name = 'is_deleted'
        ");

        foreach ($constraints as $constraint) {
            DB::connection('sqlsrv')->statement(
                'ALTER TABLE tEvaluatorhead DROP CONSTRAINT ' . $constraint->name
            );
        }

        DB::connection('sqlsrv')->statement("
            ALTER TABLE tEvaluatorhead
            ALTER COLUMN is_deleted int NOT NULL
        ");

        DB::connection('sqlsrv')->statement("
            ALTER TABLE tEvaluatorhead
            ADD CONSTRAINT DF_tEvaluatorhead_is_deleted DEFAULT 0 FOR is_deleted
        ");
    }

    public function down(): void
    {
        if (!Schema::connection('sqlsrv')->hasColumn('tEvaluatorhead', 'is_deleted')) {
            return;
        }

        DB::connection('sqlsrv')->statement("
            ALTER TABLE tEvaluatorhead
            ALTER COLUMN is_deleted bit NOT NULL
        ");
    }
};
