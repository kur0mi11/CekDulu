<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('reported_value', 30)->index();
            $table->date('incident_start_date');
            $table->date('incident_end_date');
            $table->text('chronology');
            $table->string('evidence_file');

            $table->string('verification_code', 16);
            $table->timestamp('code_expires_at');
            $table->timestamp('ownership_verified_at')->nullable();

            $table->enum('status', [
                'waiting_ownership',
                'pending',
                'need_revision',
                'pending_admin_review',
                'approved',
                'rejected',
                'expired',
            ])->default('waiting_ownership');

            $table->foreignId('verifier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revision_note')->nullable();
            $table->text('public_clarification')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_disputes');
    }
};