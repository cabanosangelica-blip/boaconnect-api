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
        Schema::create('privacy_notice_acceptances', function (Blueprint $table) {
            $table->id();

            $table->uuid('acceptance_token')->unique();

            $table->foreignId('privacy_notice_id')
                ->constrained('privacy_notices')
                ->restrictOnDelete();

            $table->string('recipient');
            $table->string('channel', 20);

            $table->string('notice_version', 20);
            $table->char('notice_content_hash', 64);

            $table->timestamp('accepted_at');

            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->index(['recipient', 'channel']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('privacy_notice_acceptances');
    }
};
