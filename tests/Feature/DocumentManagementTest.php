<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\SectionType;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = [
        'title' => 'La dignidad humana',
        'description' => 'Una reflexión',
        'analysis_mode' => 'comparative',
        'phrases' => [['text' => 'Primera frase', 'author' => 'Yo'], ['text' => '', 'author' => ''], ['text' => 'Segunda frase', 'author' => null]],
    ];

    /** A real one-pixel image, so that the tests don't need the GD extension. */
    private function png(): File
    {
        return UploadedFile::fake()->createWithContent('a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function create(?User $user = null): Document
    {
        $this->actingAs($user ?? User::factory()->create())->post('/documentos', self::FORM)->assertSessionHasNoErrors();

        return Document::latest('id')->first();
    }

    public function test_a_document_starts_with_its_phrases_and_three_sections(): void
    {
        $document = $this->create();

        $this->assertSame(['Primera frase', 'Segunda frase'], $document->phrases->pluck('text')->all());
        $this->assertSame([SectionType::CentralPhrase, SectionType::Introduction, SectionType::Conclusions], $document->sections->pluck('type')->all());
        $this->get("/documentos/$document->id")->assertOk()->assertSee('Primera frase')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_a_document_needs_a_title_and_one_phrase(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/documentos', ['title' => '', 'analysis_mode' => 'individual', 'phrases' => [['text' => '']]])
            ->assertSessionHasErrors(['title', 'phrases' => 'Escriba al menos una frase.']);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_title_and_phrases_can_be_changed(): void
    {
        $document = $this->create();
        $this->get("/documentos/$document->id/datos")->assertOk()->assertSee('Segunda frase');
        $this->put("/documentos/$document->id", [...self::FORM, 'title' => 'Otro título', 'phrases' => [['text' => 'Única']]]);

        $this->assertSame('Otro título', $document->fresh()->title);
        $this->assertSame(['Única'], $document->phrases()->pluck('text')->all());
    }

    public function test_an_archived_document_is_read_only_until_it_is_reactivated(): void
    {
        $document = $this->create();
        $section = $document->sections->last();
        $this->post("/documentos/$document->id/archivar");

        $this->get('/documentos')->assertDontSee('La dignidad humana</a>', false);
        $this->get('/documentos?archivados=1')->assertSee('La dignidad humana');
        $this->get("/documentos/$document->id")->assertRedirect("/documentos/$document->id/vista-previa");
        $this->putJson("/documentos/$document->id/secciones/$section->id", ['title' => 'x', 'content' => '{"type":"doc"}', 'revision' => 1])->assertForbidden();

        $this->post("/documentos/$document->id/reactivar");
        $this->assertSame(DocumentStatus::Draft, $document->fresh()->status);
    }

    public function test_a_duplicate_is_independent_and_has_its_own_images(): void
    {
        Storage::fake('local');
        $document = $this->create();
        $asset = $this->postJson("/documentos/$document->id/imagenes", ['image' => $this->png()])->assertCreated()->json('id');
        $section = $document->sections->last();
        $section->setRelation('document', $document)->forceFill(['content' => ['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['assetId' => $asset, 'alt' => 'Foto']]]]])->save();

        $this->post("/documentos/$document->id/duplicar");
        $copy = Document::latest('id')->first();
        $copied = $copy->sections->last()->content['content'][0]['attrs'];

        $this->assertSame('La dignidad humana (copia)', $copy->title);
        $this->assertCount(2, $copy->phrases);
        $this->assertSame($copy->assets->sole()->id, $copied['assetId']);
        $this->assertNotSame($document->assets->sole()->path, $copy->assets->sole()->path);
        Storage::disk('local')->assertExists($copy->assets->sole()->path);
        $this->get("/documentos/$copy->id/vista-previa")->assertSee("/imagenes/{$copied['assetId']}", false);
    }

    public function test_another_author_cannot_reach_any_document_route(): void
    {
        Storage::fake('local');
        $document = $this->create();
        $section = $document->sections->last();
        $asset = $this->postJson("/documentos/$document->id/imagenes", ['image' => $this->png()])->json('id');
        $base = "/documentos/$document->id";
        $this->actingAs(User::factory()->create());

        foreach ([$base, "$base/datos", "$base/vista-previa", "$base/versiones", "$base/secciones/$section->id/versiones", "/imagenes/$asset"] as $url) {
            $this->get($url)->assertForbidden();
        }

        foreach (['duplicar', 'archivar', 'reactivar', 'versiones', 'secciones', 'imagenes', "secciones/$section->id/duplicar", "secciones/$section->id/recuperar"] as $path) {
            $this->postJson("$base/$path")->assertForbidden();
        }

        $this->put($base, self::FORM)->assertForbidden();
        $this->putJson("$base/orden")->assertForbidden();
        $this->putJson("$base/secciones/$section->id")->assertForbidden();
        $this->deleteJson("$base/secciones/$section->id")->assertForbidden();
    }

    public function test_a_section_cannot_be_reached_through_another_document(): void
    {
        $user = User::factory()->create();
        $other = $this->create();
        $mine = $this->create($user);
        $section = $other->sections->last();

        $this->putJson("/documentos/$mine->id/secciones/$section->id", ['title' => 'x', 'content' => '{"type":"doc"}', 'revision' => 1])->assertNotFound();
        $this->deleteJson("/documentos/$mine->id/secciones/$section->id")->assertNotFound();
        $this->assertNotNull(DocumentSection::find($section->id));
    }

    public function test_only_real_images_are_accepted(): void
    {
        Storage::fake('local');
        $document = $this->create();
        $url = "/documentos/$document->id/imagenes";

        foreach ([
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;'),
            $this->png()->size(9000),
        ] as $file) {
            $this->postJson($url, ['image' => $file])->assertUnprocessable();
        }

        $id = $this->postJson($url, ['image' => $this->png()])->assertCreated()->json('id');
        $this->get("/imagenes/$id")->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
