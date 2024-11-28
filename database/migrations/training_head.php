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
        Schema::create('table_training_and_eval_head', function (Blueprint $table) {
            $table->id('event_id');
            $table->string('event_name');
            $table->string('event_date_time');
            $table->string('event_date_time_end');
            $table->string('speaker');
            $table->string('speaker_designation');
            $table->integer('type_of_event');
            $table->string('location');
            $table->string('questionnaire_id');
            $table->boolean('select_attendees')->default(false);
            $table->boolean('with_bond')->default(false);
            $table->string('meeting_id')->nullable();
            $table->string('meeting_password')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_training_and_eval_head');
    }
};
