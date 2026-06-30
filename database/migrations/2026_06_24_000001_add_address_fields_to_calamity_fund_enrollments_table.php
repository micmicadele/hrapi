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
        Schema::connection('sqlsrv')->table('tCfdEnrollment', function (Blueprint $table) {
            foreach ($this->addressColumns() as $column) {
                if (!Schema::connection('sqlsrv')->hasColumn('tCfdEnrollment', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->table('tCfdEnrollment', function (Blueprint $table) {
            foreach ($this->addressColumns() as $column) {
                if (Schema::connection('sqlsrv')->hasColumn('tCfdEnrollment', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function addressColumns(): array
    {
        return [
            'hunit',
            'hstreet',
            'hlot',
            'hbuilding',
            'hsubd',
            'hregion',
            'hprovince',
            'hcity',
            'hbrgy',
            'punit',
            'pstreet',
            'plot',
            'pbuilding',
            'psubd',
            'pregion',
            'pprovince',
            'pcity',
            'pbrgy',
        ];
    }
};
