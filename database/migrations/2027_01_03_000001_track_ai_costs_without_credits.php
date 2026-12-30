<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->unsignedInteger('cache_write_tokens')->default(0)->after('cached_tokens');
            // Part of the output tokens that never shows as text.
            $table->unsignedInteger('reasoning_tokens')->default(0)->after('output_tokens');
            $table->string('reasoning_effort', 20)->nullable()->after('model');
            // Credits are no longer used. Their old records stay in the database.
            $table->unsignedInteger('credits')->default(0)->change();
        });

        // Prices saved on the settings page win over config/ai.php, where this model had half its real price.
        $row = DB::table('settings')->where('key', 'ai.prices')->first();
        $prices = $row ? json_decode($row->value, true) : [];

        if (($prices['gpt-6.1-terra'] ?? null) == ['input' => 0.5, 'cached' => 0.025, 'output' => 2.5]) {
            $prices['gpt-6.1-terra'] = ['input' => 1.0, 'cached' => 0.05, 'output' => 5.0];
            DB::table('settings')->where('key', 'ai.prices')->update(['value' => json_encode($prices)]);
        }
    }

    public function down(): void
    {
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropColumn(['cache_write_tokens', 'reasoning_tokens', 'reasoning_effort']);
            $table->unsignedInteger('credits')->default(null)->change();
        });
    }
};
