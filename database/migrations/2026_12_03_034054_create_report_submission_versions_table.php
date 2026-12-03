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
        Schema::create('report_submission_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('report_submission_id')
                ->constrained('report_submissions')
                ->cascadeOnDelete();

            $table->unsignedInteger('version_number');

            $table->string('file_path');
            $table->string('file_filename');

            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['report_submission_id', 'version_number'],
                'report_version_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_submission_versions');
    }
};
