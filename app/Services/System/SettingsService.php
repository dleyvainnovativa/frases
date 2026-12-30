<?php

namespace App\Services\System;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Settings that an administrator can change on screen. They are laid over the
 * configuration when the application starts, so the rest of the code just reads
 * config(). Secrets, such as the OpenAI key, stay in .env.
 */
class SettingsService
{
    /** The only configuration keys that the database may change. */
    public const KEYS = [
        'app.name', 'app.tagline', 'app.alert_email',
        'ai.model', 'ai.reasoning_effort', 'ai.prices', 'ai.pesos_per_dollar',
        'ai.limits.requests_per_minute', 'ai.limits.operations_per_day',
    ];

    public function apply(): void
    {
        try {
            $settings = Setting::whereIn('key', self::KEYS)->get()->pluck('value', 'key');
        } catch (QueryException) {
            // The database or its table does not exist yet, as during installation.
            return;
        }

        config($settings->all());

        if ($settings->has('app.name')) {
            config(['mail.from.name' => $settings['app.name']]);
        }
    }

    /** @param  array<string, mixed>  $values  By configuration key */
    public function save(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach (array_intersect_key($values, array_flip(self::KEYS)) as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        $this->apply();
    }
}
