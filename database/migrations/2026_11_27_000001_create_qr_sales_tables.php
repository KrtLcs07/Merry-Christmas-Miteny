<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_batches', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('generated_by')->constrained('users');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        Schema::create('codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('code_batches');
            $table->string('reference')->unique();
            $table->char('token_hash', 64)->unique();
            $table->text('token_encrypted');
            $table->enum('status', ['available', 'sold', 'revoked'])->default('available')->index();
            $table->foreignId('generated_by')->constrained('users');
            $table->timestamp('generated_at');
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('code_id')->unique()->constrained('codes');
            $table->text('etu_encrypted');
            $table->foreignId('seller_id')->constrained('users');
            $table->uuid('submission_key')->unique();
            $table->timestamp('sold_at')->index();
            $table->timestamps();
        });

        Schema::create('generation_previews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->text('payload_encrypted');
            $table->timestamp('expires_at')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('security_passwords', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('slot_number')->unique();
            $table->string('label');
            $table->string('password_hash');
            $table->timestamp('configured_at');
            $table->timestamps();
        });

        Schema::create('revelation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales');
            $table->foreignId('requested_by')->constrained('users');
            $table->enum('status', ['pending', 'approved', 'rejected', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('expires_at')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('revelation_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('revelation_requests')->cascadeOnDelete();
            $table->unsignedTinyInteger('slot_number');
            $table->enum('status', ['approved', 'rejected']);
            $table->timestamp('validated_at');
            $table->unique(['request_id', 'slot_number']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('revelation_approvals');
        Schema::dropIfExists('revelation_requests');
        Schema::dropIfExists('security_passwords');
        Schema::dropIfExists('generation_previews');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('codes');
        Schema::dropIfExists('code_batches');
    }
};
