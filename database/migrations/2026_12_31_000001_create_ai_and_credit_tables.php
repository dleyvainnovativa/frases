<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Cached totals of credit_transactions. Available credits are balance minus reserved.
            $table->unsignedInteger('credit_balance')->default(0);
            $table->unsignedInteger('credit_reserved')->default(0);
        });

        Schema::create('ai_generation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('status', 20)->default('running');
            $table->json('settings');
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();
            $table->index(['document_id', 'status']);
        });

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_generation_run_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('document_section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('philosophical_perspective_id')->nullable()->constrained()->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('operation', 30);
            $table->unsignedTinyInteger('stage')->default(1);
            $table->string('status', 20)->default('queued');
            $table->json('input');
            $table->json('result')->nullable();
            $table->unsignedInteger('prompt_version');
            $table->unsignedInteger('perspective_version')->nullable();
            $table->string('model', 100)->nullable();
            $table->string('response_id')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('cached_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('api_cost', 12, 6)->nullable();
            $table->unsignedInteger('credits');
            $table->unsignedInteger('credits_charged')->default(0);
            $table->string('error_code', 40)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'next_check_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('ai_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_generation_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_section_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->json('content');
            $table->json('selection')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->index(['document_id', 'status']);
        });

        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('ai_generation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('balance_change')->default(0);
            $table->integer('reserved_change')->default(0);
            $table->unsignedInteger('balance_after');
            $table->string('note')->nullable();
            // One reservation and one outcome per generation, whatever is retried.
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('created_at');
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('ai_suggestions');
        Schema::dropIfExists('ai_generations');
        Schema::dropIfExists('ai_generation_runs');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['credit_balance', 'credit_reserved']));
    }
};
