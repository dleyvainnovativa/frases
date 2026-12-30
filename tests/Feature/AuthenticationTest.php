<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        foreach (['/documentos', '/cuenta', '/admin/invitaciones'] as $url) {
            $this->get($url)->assertRedirect('/iniciar-sesion');
        }
    }

    public function test_a_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/iniciar-sesion', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/documentos');
        $this->assertAuthenticatedAs($user);

        $this->post('/cerrar-sesion');
        $this->assertGuest();
    }

    public function test_wrong_credentials_are_explained_in_spanish(): void
    {
        $user = User::factory()->create();

        $this->post('/iniciar-sesion', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
        $this->assertGuest();
    }

    public function test_login_is_limited_after_five_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/iniciar-sesion', ['email' => $user->email, 'password' => 'incorrecta']);
        }

        $this->post('/iniciar-sesion', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_public_registration_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.com'])->assertNotFound();
    }

    public function test_a_password_can_be_reset_with_the_emailed_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/recuperar-contrasena', ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token, $user) {
            $token = $notification->token;
            $mail = $notification->toMail($user);
            $this->assertSame('Cambie su contraseña', $mail->subject);
            $this->assertStringContainsString('/restablecer-contrasena/', $mail->actionUrl);

            $html = (string) $mail->render();
            foreach (['Hola:', 'Saludos,', 'no funciona, copie y pegue', 'Todos los derechos reservados.'] as $text) {
                $this->assertStringContainsString($text, $html);
            }

            return true;
        });

        $this->get("/restablecer-contrasena/$token?email=$user->email")->assertOk();
        $this->post('/restablecer-contrasena', [
            'token' => $token, 'email' => $user->email,
            'password' => 'nuevaclave2027', 'password_confirmation' => 'nuevaclave2027',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nuevaclave2027', $user->fresh()->password));
    }

    public function test_the_reset_form_does_not_reveal_who_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from('/recuperar-contrasena')->post('/recuperar-contrasena', ['email' => $user->email]);
        $unknown = $this->from('/recuperar-contrasena')->post('/recuperar-contrasena', ['email' => 'nadie@example.com']);

        $unknown->assertRedirect('/recuperar-contrasena')->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
        $known->assertRedirect('/recuperar-contrasena')->assertSessionHas('status', __('passwords.sent'));
    }

    public function test_the_account_page_changes_only_the_name(): void
    {
        $user = User::factory()->create(['email' => 'original@example.com']);

        $this->actingAs($user)->put('/cuenta/datos', ['name' => 'Nombre Nuevo', 'email' => 'otro@example.com', 'role' => 'administrator'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Nombre Nuevo', $user->name);
        $this->assertSame('original@example.com', $user->email);
        $this->assertFalse($user->isAdministrator());
    }

    public function test_changing_the_password_requires_the_current_one(): void
    {
        $user = User::factory()->create();
        $new = ['password' => 'nuevaclave2027', 'password_confirmation' => 'nuevaclave2027'];

        $this->actingAs($user)->put('/cuenta/contrasena', ['current_password' => 'incorrecta', ...$new])
            ->assertSessionHasErrorsIn('updatePassword', ['current_password' => 'La contraseña actual no es correcta.']);
        $this->actingAs($user)->put('/cuenta/contrasena', ['current_password' => 'password', ...$new])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nuevaclave2027', $user->fresh()->password));
    }
}
