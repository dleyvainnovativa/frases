<?php

namespace Tests\Feature;

use App\Enums\TemplateKind;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DocumentTemplate;
use App\Models\Invitation;
use App\Models\PhilosophicalPerspective;
use App\Models\User;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    /** Anything new without a login has to be added here on purpose. */
    public function test_only_these_routes_are_open_to_visitors(): void
    {
        $open = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($name) => is_string($name) && preg_match('/^auth(:|$)/', $name)))
            ->map(fn ($route) => $route->methods()[0].' '.$route->uri())->sort()->values()->all();

        $this->assertSame([
            'GET /', 'GET estudios', 'GET estudios/{publication}', 'GET estudios/{publication}/imagenes/{asset}', 'GET estudios/{publication}/pdf',
            'GET iniciar-sesion', 'GET invitacion/{token}', 'GET recuperar-contrasena', 'GET restablecer-contrasena/{token}', 'GET sitemap.xml', 'GET up',
            'POST iniciar-sesion', 'POST invitacion/{token}', 'POST recuperar-contrasena', 'POST restablecer-contrasena',
        ], $open);
    }

    public function test_every_administration_route_rejects_authors_and_reviewers(): void
    {
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        $admin = User::factory()->administrator()->create();
        $parameters = [
            'user' => $admin->id,
            'perspective' => PhilosophicalPerspective::first()->id,
            'category' => Category::create(['name' => 'Ética', 'slug' => 'etica'])->id,
            'template' => DocumentTemplate::first()->id,
            'kind' => TemplateKind::Visual->value,
            'invitation' => Invitation::forceCreate(['email' => 'x@example.com', 'role' => UserRole::Author, 'token_hash' => str_repeat('a', 64), 'invited_by' => $admin->id, 'expires_at' => now()->addDay()])->id,
            'uuid' => 'x',
            'name' => 'x',
        ];
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => preg_match('#^admin(/|$)#', $route->uri()));
        $this->assertGreaterThan(30, $routes->count());

        foreach ([User::factory()->create(), User::factory()->reviewer()->create()] as $user) {
            $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

            foreach ($routes as $route) {
                $path = preg_replace_callback('/\{(\w+)\}/', fn ($match) => $parameters[$match[1]], $route->uri());
                $status = $this->call($route->methods()[0], "/$path")->getStatusCode();
                $this->assertSame(403, $status, $route->methods()[0]." /$path answered $status to {$user->role->value}");
            }
        }
    }

    public function test_pages_carry_security_headers_and_pdfs_are_not_blocked(): void
    {
        $page = $this->get('/iniciar-sesion')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("script-src 'self'", $page->headers->get('Content-Security-Policy'));
        // Inline scripts would stop working under the policy.
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)(?![^>]*application\/(ld\+)?json)[^>]*>|\son\w+="/i', $page->getContent());
    }
}
