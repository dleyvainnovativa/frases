<?php

namespace Tests\Feature;

use App\Enums\AnalysisMode;
use App\Enums\TemplateKind;
use App\Enums\UserRole;
use App\Models\DocumentTemplate;
use App\Models\SystemError;
use App\Models\User;
use App\Notifications\ErrorAlert;
use App\Services\AI\CostEstimator;
use App\Services\Documents\DocumentService;
use App\Services\Exports\DocumentPdf;
use App\Services\System\ErrorMonitor;
use App\Services\System\SettingsService;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        $this->admin = User::factory()->administrator()->create();
        $this->actingAs($this->admin);
    }

    public function test_the_pages_open_with_and_without_content(): void
    {
        $pages = ['/admin', '/admin/usuarios?buscar=a', '/admin/documentos?buscar=a&estado=draft', '/admin/publicaciones?visibilidad=public', '/admin/plantillas', '/admin/plantillas/crear/visual',
            '/admin/plantillas/crear/content', '/admin/plantillas/'.DocumentTemplate::where('slug', 'ensayo')->value('id').'/editar', '/admin/configuracion', '/admin/sistema',
            '/admin/uso-de-ia?mes=2026-02', '/admin/uso-de-ia?mes=x'];

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }

        $this->document();
        SystemError::create(['fingerprint' => sha1('x'), 'type' => 'X', 'message' => '<b>malo</b>', 'place' => 'app/X.php:1', 'last_seen_at' => now()]);
        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSee('<b>malo</b>', false);
        }
    }

    public function test_a_disabled_person_is_signed_out_and_cannot_return(): void
    {
        $author = User::factory()->create();
        $this->put("/admin/usuarios/$author->id", ['role' => 'author', 'active' => 0])->assertSessionHasNoErrors();
        $this->assertNotNull($author->fresh()->disabled_at);

        $this->actingAs($author->fresh())->get('/documentos')->assertRedirect('/iniciar-sesion');
        $this->assertGuest();
        $this->post('/iniciar-sesion', ['email' => $author->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $author->fresh()->forceFill(['disabled_at' => null])->save();
        $this->post('/iniciar-sesion', ['email' => $author->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($author);
    }

    public function test_administrators_cannot_change_themselves(): void
    {
        $this->put("/admin/usuarios/{$this->admin->id}", ['role' => 'author', 'active' => 1])->assertForbidden();
        $other = User::factory()->create();
        $this->put("/admin/usuarios/$other->id", ['role' => 'reviewer', 'active' => 1]);
        $this->assertSame(UserRole::Reviewer, $other->fresh()->role);
        $this->put("/admin/usuarios/$other->id", ['role' => 'dueño', 'active' => 1])->assertSessionHasErrors('role');
    }

    public function test_settings_take_effect_and_secrets_cannot_be_set(): void
    {
        $data = [
            'name' => 'Mi sitio', 'tagline' => '', 'alert_email' => 'avisos@example.com', 'model' => 'modelo-nuevo', 'reasoning_effort' => 'low', 'requests_per_minute' => 7, 'operations_per_day' => 50, 'pesos_per_dollar' => 18.5,
            'prices' => [['model' => 'modelo-nuevo', 'input' => 1.5, 'cached' => 0.1, 'output' => 6], ['model' => '', 'input' => '', 'cached' => '', 'output' => '']],
            'key' => 'robada',
        ];
        $key = config('ai.key');
        $this->put('/admin/configuracion', $data)->assertSessionHasNoErrors();
        $this->refreshApplicationSettings();

        $this->assertSame(['Mi sitio', 'modelo-nuevo', 7], [config('app.name'), config('ai.model'), config('ai.limits.requests_per_minute')]);
        $this->assertEquals(['modelo-nuevo' => ['input' => 1.5, 'cached' => 0.1, 'output' => 6]], config('ai.prices'));
        $this->assertSame($key, config('ai.key'));
        $this->get('/admin/configuracion')->assertSee('modelo-nuevo')->assertSee('Mi sitio');
        $this->assertSame('$37.00 MXN', CostEstimator::format(2.0));
        $this->put('/admin/configuracion', [...$data, 'pesos_per_dollar' => 0])->assertSessionHasErrors('pesos_per_dollar');
    }

    public function test_document_types_are_written_as_plain_lines(): void
    {
        $data = ['name' => 'Homilía', 'description' => 'D', 'position' => 9, 'enabled' => 1, 'sections' => "introducción\n\nPerspectivas\nLlamado: a la acción\nConclusiones", 'perspectives' => ['catolica'], 'depth' => 'brief', 'tone' => 'plain', 'style' => 'editorial'];
        $this->post('/admin/plantillas/content', $data)->assertSessionHasNoErrors();
        $this->assertSame(['introduction', 'perspectives', 'custom:Llamado: a la acción', 'conclusions'], DocumentTemplate::where('slug', 'homilia')->sole()->config['sections']);

        $document = $this->document('homilia');
        $this->assertSame(['Frase central', 'Introducción', 'Visión católica', 'Llamado: a la acción', 'Conclusiones'], $document->sections()->orderBy('position')->pluck('title')->all());
    }

    public function test_one_template_of_each_kind_always_stays_active(): void
    {
        DocumentTemplate::where('kind', TemplateKind::Visual)->where('slug', '!=', 'reflexivo')->update(['enabled' => false]);
        $style = DocumentTemplate::where('slug', 'reflexivo')->sole();
        $data = ['name' => 'R', 'description' => 'D', 'position' => 0, ...$style->config, 'header' => 0];

        $this->put("/admin/plantillas/$style->id", [...$data, 'enabled' => 0])->assertSessionHasErrors('enabled');
        $this->put("/admin/plantillas/$style->id", [...$data, 'enabled' => 1, 'text_color' => 'red;}'])->assertSessionHasErrors('text_color');
        $this->put("/admin/plantillas/$style->id", [...$data, 'enabled' => 1, 'size' => 15])->assertSessionHasNoErrors();
        $this->assertEquals(15, $style->fresh()->config['size']);
    }

    public function test_a_changed_style_renews_the_published_pdf(): void
    {
        Storage::fake('local');
        $document = $this->document();
        $document->sections()->first()->update(['content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Texto']]]]]]);
        $this->post("/documentos/$document->id/publicar", ['visibility' => 'public', 'allows_pdf' => 1, 'slug' => 'x', 'excerpt' => 'Resumen'])->assertSessionHasNoErrors();
        $version = $document->publication()->sole()->version;
        $pdf = fn () => app(DocumentPdf::class)->fromPublishedVersion($version->fresh());

        $pdf();
        $first = Storage::files("publications/$document->id");
        $pdf();
        $this->assertSame($first, Storage::files("publications/$document->id"));

        $style = DocumentTemplate::where('slug', 'reflexivo')->sole();
        $style->update(['config' => [...$style->config, 'size' => 16]]);
        $pdf();
        $this->assertCount(1, Storage::files("publications/$document->id"));
        $this->assertNotSame($first, Storage::files("publications/$document->id"));
    }

    public function test_equal_errors_are_grouped_and_sent_once_a_day(): void
    {
        Notification::fake();
        config(['app.alert_email' => 'avisos@example.com']);
        $fail = fn () => new RuntimeException('Falla');

        app(ErrorMonitor::class)->record($fail());
        app(ErrorMonitor::class)->record($fail());
        $this->assertSame(2, SystemError::sole()->times);
        Notification::assertSentOnDemandTimes(ErrorAlert::class, 1);

        $this->travel(25)->hours();
        app(ErrorMonitor::class)->record($fail());
        Notification::assertSentOnDemandTimes(ErrorAlert::class, 2);
    }

    public function test_failed_jobs_can_be_retried_or_removed(): void
    {
        [$one, $two] = [(string) Str::uuid(), (string) Str::uuid()];
        foreach ([$one, $two] as $uuid) {
            DB::table('failed_jobs')->insert(['uuid' => $uuid, 'connection' => 'database', 'queue' => 'default', 'payload' => json_encode(['uuid' => $uuid, 'displayName' => 'App\\Jobs\\AdvanceGenerations', 'attempts' => 1]), 'exception' => "Error: algo\n#0 ruta", 'failed_at' => now()]);
        }
        $this->get('/admin/sistema')->assertSee('AdvanceGenerations')->assertSee('Error: algo')->assertDontSee('#0 ruta');

        $this->post("/admin/sistema/trabajos/$one/reintentar")->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->delete("/admin/sistema/trabajos/$two");
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->delete("/admin/sistema/trabajos/$two")->assertNotFound();
    }

    private function refreshApplicationSettings(): void
    {
        app(SettingsService::class)->apply();
    }

    private function document(string $template = 'estudio')
    {
        return app(DocumentService::class)->create($this->admin, ['title' => 'La dignidad', 'description' => null, 'analysis_mode' => AnalysisMode::cases()[0]->value, 'phrases' => [['text' => 'Una frase', 'author' => null]], 'template' => $template]);
    }
}
