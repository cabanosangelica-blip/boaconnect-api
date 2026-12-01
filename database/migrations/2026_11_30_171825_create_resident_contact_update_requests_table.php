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
        Schema::create('resident_contact_update_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id');
            $table->foreign('resident_id', 'r_correction_resident_fk')
                ->references('id')
                ->on('residents')
                ->cascadeOnDelete();

            $table->string('contact_type', 10);
            $table->string('current_contact')->nullable();
            $table->string('requested_contact');

            $table->foreignId('registration_verification_code_id');

            $table->foreign('registration_verification_code_id', 'r_correction_register_code_fk')
                ->references('id')
                ->on('verification_codes');

            $table->foreignId('contact_verification_code_id');

            $table->foreign('contact_verification_code_id', 'r_correction_contact_code_fk')
                ->references('id')
                ->on('verification_codes');

            $table->string('status', 20)->default('pending');

            $table->foreignId('reviewed_by')->nullable();
            $table->foreign('reviewed_by', 'r_correction_reviewer_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(
                ['resident_id', 'status'],
                'resident_contact_requests_resident_status_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resident_contact_update_requests');
    }
};
