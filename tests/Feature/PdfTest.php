<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\DocumentSection;
use App\Models\User;
use App\Services\Exports\DocumentPdf;
use App\Services\Exports\ImagePreparer;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PdfTest extends TestCase
{
    use RefreshDatabase;

    private function document(User $user, string $template = 'estudio'): Document
    {
        $this->actingAs($user)->post('/documentos', [
            'title' => 'La dignidad humana', 'analysis_mode' => 'individual', 'phrases' => [['text' => 'El respeto engrandece']], 'template' => $template,
        ])->assertSessionHasNoErrors();

        return Document::latest('id')->first();
    }

    private function pages(string $pdf): int
    {
        return preg_match_all('~/Type\s*/Page\b(?!s)~', $pdf);
    }

    #[DataProvider('styles')]
    public function test_each_style_makes_a_pdf(string $style, string $paper, string $size): void
    {
        $document = $this->document(User::factory()->create());
        $document->sections()->where('type', 'introduction')->first()->setRelation('document', $document)->forceFill(['content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Conforme a la naturaleza']]]]]])->save();
        $this->put("/documentos/$document->id/impresion", ['style' => $style, 'paper' => $paper, 'cover' => '1', 'contents' => '1'])->assertSessionHasNoErrors();
        $response = $this->get("/documentos/$document->id/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString("/MediaBox [0.000 0.000 $size]", $response->getContent());
        $this->assertSame(3, $this->pages($response->getContent()));
    }

    public static function styles(): array
    {
        return [['reflexivo', 'letter', '612.000 792.000'], ['academico', 'a4', '595.280 841.890'], ['editorial', 'letter', '612.000 792.000']];
    }

    public function test_the_cover_and_the_contents_are_optional(): void
    {
        $document = $this->document(User::factory()->create());
        $this->put("/documentos/$document->id/impresion", ['style' => 'editorial', 'paper' => 'letter', 'cover' => '0', 'contents' => '0']);

        $this->assertSame(1, $this->pages($this->get("/documentos/$document->id/pdf")->getContent()));
        $this->put("/documentos/$document->id/impresion", ['style' => 'inventado', 'paper' => 'legal', 'cover' => '0', 'contents' => '0'])->assertSessionHasErrors(['style', 'paper']);
    }

    public function test_the_download_has_a_readable_name(): void
    {
        $document = $this->document(User::factory()->create());

        $this->get("/documentos/$document->id/pdf?descargar=1")->assertHeader('Content-Disposition', 'attachment; filename="la-dignidad-humana.pdf"');
    }

    public function test_a_missing_image_does_not_block_the_pdf(): void
    {
        Storage::fake('local');
        $document = $this->document(User::factory()->create());
        $asset = DocumentAsset::forceCreate(['document_id' => $document->id, 'disk' => 'local', 'path' => 'falta.png', 'mime_type' => 'image/png', 'size' => 1, 'width' => 5, 'height' => 5]);
        $document->sections()->where('type', 'introduction')->first()->setRelation('document', $document)
            ->forceFill(['content' => ['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['assetId' => $asset->id, 'alt' => '']]]]])->save();

        $this->assertStringStartsWith('%PDF', app(DocumentPdf::class)->fromDraft($document->fresh()));
    }

    public function test_large_and_webp_images_are_prepared_for_paper(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Needs the gd extension.');
        }

        Storage::fake('local');
        $image = imagecreatetruecolor(3000, 1000);
        ob_start();
        imagewebp($image);
        Storage::put('a.webp', ob_get_clean());
        $asset = (new DocumentAsset)->forceFill(['id' => 1, 'disk' => 'local', 'path' => 'a.webp', 'mime_type' => 'image/webp', 'width' => 3000, 'height' => 1000]);
        $uri = app(ImagePreparer::class)->dataUri($asset);

        $this->assertStringStartsWith('data:image/jpeg;base64,', $uri);
        $this->assertSame([1600, 533], array_slice(getimagesizefromstring(base64_decode(substr($uri, 23))), 0, 2));
    }

    public function test_the_pdf_of_an_article_follows_its_permission(): void
    {
        Storage::fake('local');
        $document = $this->document(User::factory()->administrator()->create());
        $settings = ['visibility' => 'public', 'allows_pdf' => '1', 'category_id' => ''];
        $this->post("/documentos/$document->id/publicar", $settings);
        $this->post(route('logout'))->assertRedirect();
        $this->get('/estudios/la-dignidad-humana/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertCount(1, Storage::allFiles('publications'));

        $this->actingAs($document->user)->put("/documentos/$document->id/publicar", [...$settings, 'allows_pdf' => '0']);
        $this->get('/estudios/la-dignidad-humana/pdf')->assertNotFound();
    }

    public function test_an_essay_starts_with_the_sections_and_settings_of_its_template(): void
    {
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        $document = $this->document(User::factory()->create(), 'ensayo');

        $this->assertSame(
            ['central_phrase', 'summary', 'introduction', 'philosophical_analysis', 'philosophical_analysis', 'comparison', 'synthesis', 'conclusions', 'references'],
            $document->sections->map(fn (DocumentSection $section) => $section->type->value)->all(),
        );
        $this->assertCount(2, $document->perspectives);
        $this->assertSame('academico', $document->printSettings()['style']);
        $this->assertSame('deep', $document->settings['depth']);
    }
}
