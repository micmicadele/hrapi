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
        Schema::create('hr_tbl_log_edit_approval', function (Blueprint $table) {
            $table->id('uid');
            $table->string('forediting');
            $table->string('requested_by');
            $table->string('approved_by');
            $table->string('forwarded_to');
            $table->integer('status')->default(0);
            // 0 pending, 1 approved, 2 disapproved
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hr_tbl_log_edit_approval');
    }
};
