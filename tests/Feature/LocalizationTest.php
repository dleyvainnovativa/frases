<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_regional_settings(): void
    {
        $this->assertSame('es_MX', app()->getLocale());
        $this->assertSame('America/Mexico_City', now()->timezoneName);
        $this->assertSame('diciembre', now()->setDate(2026, 12, 29)->translatedFormat('F'));
        $this->get('/iniciar-sesion')->assertSee('<html lang="es-MX">', false);
    }

    /** Fails when a Laravel upgrade adds a validation rule we have not translated. */
    public function test_every_framework_validation_message_is_translated(): void
    {
        $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $spanish = require lang_path('es_MX/validation.php');
        unset($english['custom'], $english['attributes']);

        foreach ($english as $rule => $message) {
            $this->assertArrayHasKey($rule, $spanish);
            if (is_array($message)) {
                $this->assertEqualsCanonicalizing(array_keys($message), array_keys($spanish[$rule]), $rule);
            }
        }
    }

    public function test_error_pages_are_in_spanish(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('Página no encontrada');
    }
}
