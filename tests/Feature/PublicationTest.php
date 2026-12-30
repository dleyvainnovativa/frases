<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\DocumentPublication;
use App\Models\DocumentReview;
use App\Models\PhilosophicalPerspective;
use App\Models\User;
use App\Notifications\ReviewDecided;
use App\Notifications\ReviewRequested;
use App\Services\AI\ContentConverter;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicationTest extends TestCase
{
    use RefreshDatabase;

    private const SETTINGS = ['visibility' => 'public', 'allows_pdf' => '1', 'category_id' => ''];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
    }

    private function document(User $user, string $text = 'Texto original', string $title = 'La dignidad humana'): Document
    {
        $this->actingAs($user)->post('/documentos', [
            'title' => $title, 'description' => null, 'analysis_mode' => 'individual', 'phrases' => [['text' => 'El respeto engrandece', 'author' => 'Antonio']],
        ])->assertSessionHasNoErrors();
        $document = Document::latest('id')->first();
        $this->write($document, $text);

        return $document;
    }

    private function write(Document $document, string $text, array $extra = []): void
    {
        $section = $document->sections()->where('type', 'introduction')->first()->setRelation('document', $document);
        $section->forceFill(['content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]], ...$extra]]])->save();
    }

    private function publish(Document $document, array $settings = []): DocumentPublication
    {
        $this->actingAs(User::factory()->administrator()->create())->post("/documentos/$document->id/publicar", [...self::SETTINGS, ...$settings])->assertSessionHasNoErrors();

        return $document->publication()->firstOrFail();
    }

    public function test_an_article_changes_only_when_it_is_published_again(): void
    {
        $document = $this->document(User::factory()->administrator()->create());
        $this->publish($document);
        $this->write($document, 'Texto nuevo');
        $document->update(['title' => 'Otro título']);

        $this->get('/estudios/la-dignidad-humana')->assertOk()->assertSee('Texto original')->assertDontSee('Texto nuevo')->assertDontSee('Otro título')->assertDontSee('Conclusiones');
        $this->get("/documentos/$document->id/publicar")->assertSee('los lectores todavía no ven');

        $this->publish($document);
        $this->get('/estudios/la-dignidad-humana')->assertSee('Texto nuevo')->assertSee('Otro título');
        $this->get("/documentos/$document->id/publicar")->assertSee('está al día');
        $this->assertDatabaseCount('document_publications', 1);
    }

    public function test_an_author_needs_an_approval_and_the_text_is_locked_meanwhile(): void
    {
        $author = User::factory()->create();
        $reviewer = User::factory()->reviewer()->create();
        $document = $this->document($author);
        $section = $document->sections()->first();
        $this->post("/documentos/$document->id/publicar", self::SETTINGS)->assertSessionHasNoErrors();

        $this->assertSame(DocumentStatus::InReview, $document->fresh()->status);
        $this->assertDatabaseCount('document_publications', 0);
        $this->get('/estudios/la-dignidad-humana')->assertNotFound();
        $this->putJson("/documentos/$document->id/secciones/$section->id", ['title' => 'x', 'content' => '{"type":"doc"}', 'revision' => 1])->assertForbidden();
        $this->post("/documentos/$document->id/publicar", self::SETTINGS)->assertForbidden();
        Notification::assertSentTo($reviewer, ReviewRequested::class);
        Notification::assertNotSentTo($author, ReviewRequested::class);

        $review = DocumentReview::sole();
        $this->post("/revisiones/$review->id/aprobar")->assertForbidden();
        $this->get('/revisiones')->assertForbidden();

        $this->actingAs($reviewer)->get('/revisiones')->assertSee('La dignidad humana');
        $this->get("/revisiones/$review->id")->assertOk()->assertSee('Texto original');
        $this->post("/revisiones/$review->id/aprobar")->assertRedirect('/revisiones');
        $this->get('/estudios/la-dignidad-humana')->assertOk();
        $this->assertSame(DocumentStatus::Draft, $document->fresh()->status);
        Notification::assertSentTo($author, ReviewDecided::class);
    }

    public function test_approval_publishes_what_was_sent_even_if_the_draft_changed(): void
    {
        $document = $this->document(User::factory()->create());
        $this->post("/documentos/$document->id/publicar", self::SETTINGS);
        $this->write($document, 'Cambio tardío');

        $this->actingAs(User::factory()->reviewer()->create())->post('/revisiones/'.DocumentReview::sole()->id.'/aprobar');
        $this->get('/estudios/la-dignidad-humana')->assertSee('Texto original')->assertDontSee('Cambio tardío');
    }

    public function test_a_reviewer_can_return_a_document_with_comments(): void
    {
        $author = User::factory()->create();
        $document = $this->document($author);
        $this->post("/documentos/$document->id/publicar", [...self::SETTINGS, 'visibility' => 'unlisted']);
        $url = '/revisiones/'.DocumentReview::sole()->id;

        $this->actingAs(User::factory()->reviewer()->create())->post("$url/pedir-cambios", ['comment' => ''])->assertSessionHasErrors('comment');
        $this->post("$url/pedir-cambios", ['comment' => 'Falta la fuente'])->assertRedirect('/revisiones');
        $this->post("$url/aprobar");

        $this->assertDatabaseCount('document_publications', 0);
        $this->assertSame(ReviewStatus::ChangesRequested, DocumentReview::sole()->status);
        $this->actingAs($author)->get("/documentos/$document->id/publicar")->assertSee('Falta la fuente')->assertSee('sección sin texto');
        $this->assertMatchesRegularExpression('/value="unlisted"\s+checked/', $this->get("/documentos/$document->id/publicar")->getContent());
        $this->get("/documentos/$document->id")->assertOk();
    }

    public function test_an_author_can_take_a_document_back(): void
    {
        $document = $this->document(User::factory()->create());
        $this->post("/documentos/$document->id/publicar", self::SETTINGS);
        $this->post("/documentos/$document->id/publicar/retirar-revision")->assertSessionHasNoErrors();

        $this->assertSame(DocumentStatus::Draft, $document->fresh()->status);
        $this->actingAs(User::factory()->reviewer()->create())->post('/revisiones/'.DocumentReview::sole()->id.'/aprobar')->assertSessionHasErrors('document');
        $this->assertDatabaseCount('document_publications', 0);
    }

    public function test_reviewers_cannot_approve_their_own_text(): void
    {
        $reviewer = User::factory()->reviewer()->create();
        $document = $this->document($reviewer);
        $this->post("/documentos/$document->id/publicar", self::SETTINGS);

        $this->assertSame(DocumentStatus::InReview, $document->fresh()->status);
        $this->post('/revisiones/'.DocumentReview::sole()->id.'/aprobar')->assertForbidden();
    }

    public function test_visibility_decides_who_can_open_an_article(): void
    {
        $document = $this->document(User::factory()->administrator()->create());
        $this->publish($document, ['visibility' => 'unlisted']);
        $this->post(route('logout'))->assertRedirect();

        $this->get('/estudios')->assertDontSee('La dignidad humana');
        $this->get('/sitemap.xml')->assertDontSee('la-dignidad-humana');
        $this->get('/estudios/la-dignidad-humana')->assertOk()->assertSee('noindex, nofollow', false);

        $this->actingAs($document->user)->put("/documentos/$document->id/publicar", [...self::SETTINGS, 'visibility' => 'private'])->assertSessionHasNoErrors();
        $this->get('/estudios/la-dignidad-humana')->assertNotFound();
        $this->get('/estudios/la-dignidad-humana/pdf')->assertNotFound();

        $this->put("/documentos/$document->id/publicar", self::SETTINGS);
        $this->get('/estudios')->assertSee('La dignidad humana');
        $this->get('/sitemap.xml')->assertSee('/estudios/la-dignidad-humana');
    }

    public function test_another_author_cannot_publish_or_withdraw(): void
    {
        $document = $this->document(User::factory()->create());
        $this->actingAs(User::factory()->create());

        $this->get("/documentos/$document->id/publicar")->assertForbidden();
        $this->post("/documentos/$document->id/publicar", self::SETTINGS)->assertForbidden();
        $this->put("/documentos/$document->id/publicar", self::SETTINGS)->assertForbidden();
        $this->post("/documentos/$document->id/publicar/retirar-revision")->assertForbidden();
        $this->get("/documentos/$document->id/pdf")->assertForbidden();
        $this->put("/documentos/$document->id/impresion")->assertForbidden();
    }

    public function test_readers_only_get_images_that_the_article_shows(): void
    {
        $document = $this->document(User::factory()->administrator()->create());
        [$shown, $hidden] = array_map(function (string $name) use ($document) {
            Storage::put("documents/$name", 'x');

            return DocumentAsset::forceCreate(['document_id' => $document->id, 'disk' => 'local', 'path' => "documents/$name", 'mime_type' => 'image/png', 'size' => 1, 'width' => 1, 'height' => 1]);
        }, ['a.png', 'b.png']);
        $this->write($document, 'Con imagen', [['type' => 'image', 'attrs' => ['assetId' => $shown->id, 'alt' => 'Foto']]]);
        $this->publish($document);
        $this->post(route('logout'))->assertRedirect();

        $this->get('/estudios/la-dignidad-humana')->assertSee("/estudios/la-dignidad-humana/imagenes/$shown->id", false);
        $this->get("/estudios/la-dignidad-humana/imagenes/$shown->id")->assertOk();
        $this->get("/estudios/la-dignidad-humana/imagenes/$hidden->id")->assertNotFound();
        $this->get("/imagenes/$shown->id")->assertRedirect('/iniciar-sesion');
    }

    public function test_equal_titles_get_different_addresses(): void
    {
        $user = User::factory()->administrator()->create();
        $first = $this->publish($this->document($user));
        $second = $this->publish($this->document($user));

        $this->assertSame(['la-dignidad-humana', 'la-dignidad-humana-2'], [$first->slug, $second->slug]);
    }

    public function test_readers_can_search_and_filter(): void
    {
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        $user = User::factory()->administrator()->create();
        $category = Category::create(['name' => 'Ética', 'slug' => 'etica', 'position' => 1]);
        $stoic = PhilosophicalPerspective::where('slug', 'estoica')->sole();
        $one = $this->document($user, 'La razón y la virtud', 'Primer estudio');
        $one->sections()->create(['type' => 'philosophical_analysis', 'title' => $stoic->name, 'philosophical_perspective_id' => $stoic->id, 'position' => 9, 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Conforme a la naturaleza']]]]]]);
        $this->publish($one, ['category_id' => $category->id]);
        $this->publish($this->document($user, 'Descuento del 100% garantizado', 'Segundo estudio'), ['category_id' => $category->id]);
        $this->post(route('logout'))->assertRedirect();

        $this->get('/estudios?buscar=virtud+RAZON')->assertSee('Primer estudio')->assertDontSee('Segundo estudio');
        $this->get('/estudios?buscar=100%25')->assertSee('Segundo estudio')->assertDontSee('Primer estudio');
        $this->get('/estudios?buscar=inexistente')->assertSee('No encontramos estudios');
        $this->get('/estudios?perspectiva=estoica')->assertSee('Primer estudio')->assertDontSee('Segundo estudio');
        $this->get('/estudios?categoria=etica')->assertSee('Primer estudio')->assertSee('Segundo estudio');
        $this->get('/estudios/primer-estudio')->assertSee('Continúe su lectura')->assertSee('Segundo estudio');

        $this->actingAs($user)->delete("/admin/categorias/$category->id");
        $this->get('/estudios/primer-estudio')->assertOk();
    }

    public function test_unchecked_sources_are_pointed_out_before_publishing(): void
    {
        $document = $this->document(User::factory()->create(), 'Kant lo afirma. '.ContentConverter::MARK);

        $this->get("/documentos/$document->id/publicar")->assertSee('Queda 1 aviso');
    }

    public function test_a_document_in_the_trash_takes_its_article_with_it(): void
    {
        $document = $this->document(User::factory()->administrator()->create());
        $this->publish($document);
        $document->delete();

        $this->get('/estudios/la-dignidad-humana')->assertNotFound();
        $this->get('/estudios')->assertOk()->assertDontSee('La dignidad humana');
    }

    public function test_the_article_escapes_what_authors_write(): void
    {
        $document = $this->document(User::factory()->administrator()->create(), '<script>alert(1)</script>', 'Título </script><b>');
        $publication = $this->publish($document);

        $this->get("/estudios/$publication->slug")->assertOk()->assertDontSee('<script>alert(1)', false)->assertDontSee('</script><b>', false);
    }

    public function test_the_article_has_an_index_and_no_way_to_sign_in(): void
    {
        $user = User::factory()->administrator()->create();
        $document = $this->document($user);
        $document->sections()->create(['type' => 'custom', 'title' => 'Índice', 'position' => 20, 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Uno']]]]]]);
        $document->sections()->create(['type' => 'custom', 'title' => 'Índice', 'position' => 21, 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Dos']]]]]]);
        $publication = $this->publish($document);
        $this->post(route('logout'));

        $page = $this->get("/estudios/$publication->slug")->assertOk()->assertDontSee('iniciar-sesion')->assertDontSee('Administrar')->getContent();
        preg_match_all('/ id="([^"]+)"/', $page, $ids);
        $this->assertSame($ids[1], array_unique($ids[1]));
        preg_match_all('/<li><a href="#([^"]+)"/', $page, $links);
        $this->assertNotEmpty($links[1]);
        $this->assertEmpty(array_diff($links[1], $ids[1]));
        $this->assertContains('indice-3', $links[1]);
        $this->get('/estudios')->assertOk()->assertDontSee('iniciar-sesion');
        $this->get('/iniciar-sesion')->assertOk();
    }

    public function test_the_home_page_sends_visitors_to_the_library(): void
    {
        $this->get('/')->assertRedirect('/estudios');
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/documentos');
    }
}
