<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = ['name' => 'Ana', 'password' => 'clavesegura1', 'password_confirmation' => 'clavesegura1'];

    private function invite(string $email = 'ana@example.com', string $role = 'reviewer'): string
    {
        Notification::fake();
        $this->actingAs(User::factory()->administrator()->create())
            ->post('/admin/invitaciones', compact('email', 'role'))->assertSessionHasNoErrors();
        auth()->logout();

        $url = null;
        Notification::assertSentTo(Invitation::latest('id')->first(), InvitationNotification::class, function ($notification, $channels, $invitation) use (&$url) {
            $url = $notification->toMail($invitation)->actionUrl;

            return true;
        });

        return $url;
    }

    public function test_an_invited_person_creates_an_account_with_the_invited_role(): void
    {
        $url = $this->invite('Ana@Example.com');

        $this->get($url)->assertOk()->assertSee('ana@example.com');
        $this->post($url, [...self::ACCOUNT, 'email' => 'otra@example.com', 'role' => 'administrator'])->assertRedirect('/documentos');

        $user = User::where('email', 'ana@example.com')->sole();
        $this->assertSame(UserRole::Reviewer, $user->role);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('users', ['email' => 'otra@example.com']);
    }

    public function test_an_invitation_works_only_once(): void
    {
        $url = $this->invite();
        $this->post($url, self::ACCOUNT);
        auth()->logout();

        $this->get($url)->assertStatus(410);
        $this->post($url, self::ACCOUNT)->assertRedirect($url);
        $this->assertGuest();
    }

    public function test_an_expired_or_replaced_invitation_is_rejected(): void
    {
        $first = $this->invite();
        $second = $this->invite();

        $this->get($first)->assertStatus(410);
        $this->get($second)->assertOk();

        $this->travel(8)->days();
        $this->get($second)->assertStatus(410);
    }

    public function test_the_database_does_not_store_the_token(): void
    {
        $token = basename($this->invite());

        $this->assertNotSame($token, Invitation::sole()->token_hash);
        $this->assertSame(hash('sha256', $token), Invitation::sole()->token_hash);
    }

    public function test_only_administrators_manage_invitations(): void
    {
        $this->invite();
        $invitation = Invitation::sole();

        foreach ([User::factory()->create(), User::factory()->reviewer()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin/invitaciones')->assertForbidden()->assertSee('No tiene acceso');
            $this->post('/admin/invitaciones', ['email' => 'x@example.com', 'role' => 'administrator'])->assertForbidden();
            $this->delete("/admin/invitaciones/$invitation->id")->assertForbidden();
            $this->get('/documentos')->assertDontSee('Invitaciones');
        }

        $this->assertDatabaseCount('invitations', 1);
    }

    public function test_existing_users_and_invalid_input_are_refused_in_spanish(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->post('/admin/invitaciones', ['email' => $admin->email, 'role' => 'author'])
            ->assertSessionHasErrors(['email' => 'Esa persona ya tiene una cuenta.']);
        $this->post('/admin/invitaciones', ['email' => '', 'role' => 'superusuario'])
            ->assertSessionHasErrors(['email' => 'El campo correo electrónico es obligatorio.', 'role' => 'La opción elegida en rol no es válida.']);
    }

    public function test_an_administrator_can_cancel_a_pending_invitation(): void
    {
        $url = $this->invite();
        $this->actingAs(User::factory()->administrator()->create())->delete('/admin/invitaciones/'.Invitation::sole()->id);
        auth()->logout();

        $this->get($url)->assertStatus(410);
    }
}
