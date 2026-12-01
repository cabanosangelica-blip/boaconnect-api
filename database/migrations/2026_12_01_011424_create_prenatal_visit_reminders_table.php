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
        Schema::create('prenatal_visit_reminders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('prenatal_record_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('visit_number');

            // three_days_before, due_today, overdue
            $table->string('reminder_type', 30);

            $table->date('scheduled_date');

            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['prenatal_record_id', 'visit_number', 'reminder_type'],
                'prenatal_visit_reminders_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prenatal_visit_reminders');
    }
};
