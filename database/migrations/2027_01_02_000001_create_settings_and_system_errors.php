<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Values set on the settings page. Anything missing keeps its value from config/ and .env.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value');
            $table->timestamps();
        });

        // One row per distinct error, however often it happens.
        Schema::create('system_errors', function (Blueprint $table) {
            $table->id();
            $table->char('fingerprint', 40)->unique();
            $table->string('type');
            $table->string('message', 1000);
            $table->string('place');
            $table->string('path')->nullable();
            $table->unsignedInteger('times')->default(1);
            $table->timestamp('alerted_at')->nullable();
            $table->timestamp('last_seen_at')->index()->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // Accounts are disabled, never deleted: documents and credits keep their author.
            $table->timestamp('disabled_at')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn(Blueprint $table) => $table->dropColumn('disabled_at'));
        Schema::dropIfExists('system_errors');
        Schema::dropIfExists('settings');
    }
};
