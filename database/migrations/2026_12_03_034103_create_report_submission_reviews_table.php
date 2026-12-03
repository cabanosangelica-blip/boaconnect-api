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
        Schema::create('report_submission_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('report_submission_id')
                ->constrained('report_submissions')
                ->cascadeOnDelete();

            $table->foreignId('report_submission_version_id')
                ->constrained('report_submission_versions')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('action', 30);
            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_submission_reviews');
    }
};
