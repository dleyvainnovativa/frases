<?php

namespace Tests\Feature;

use App\Enums\VersionReason;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Services\Documents\DocumentService;
use App\Services\Documents\VersionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionTest extends TestCase
{
    use RefreshDatabase;

    private Document $document;

    private DocumentSection $section;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $user = Document::factory()->create()->user;
        $this->document = app(DocumentService::class)->create($user, [
            'title' => 'Estudio', 'description' => null, 'analysis_mode' => 'individual', 'phrases' => [['text' => 'Frase']],
        ]);
        $this->section = $this->document->sections[1];
        $this->url = "/documentos/{$this->document->id}";
        $this->actingAs($user);
    }

    private function doc(string $text): array
    {
        return ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]]];
    }

    private function save(string $text, int $revision, string $title = 'Introducción')
    {
        return $this->putJson("$this->url/secciones/{$this->section->id}", ['title' => $title, 'content' => json_encode($this->doc($text)), 'revision' => $revision]);
    }

    private function ids(): array
    {
        return $this->document->sections()->pluck('id')->all();
    }

    public function test_autosave_stores_the_text_exactly_and_raises_the_revision(): void
    {
        $this->save(' con espacios ', 1)->assertOk()->assertJsonPath('revision', 2);
        $this->assertSame($this->doc(' con espacios '), $this->section->fresh()->content);
    }

    public function test_an_old_revision_is_refused_and_keeps_the_stored_text(): void
    {
        $this->save('ventana uno', 1)->assertOk();
        $this->save('ventana dos', 1)->assertStatus(409)->assertJsonPath('section.revision', 2)->assertJsonPath('section.content', $this->doc('ventana uno'));
        $this->assertSame($this->doc('ventana uno'), $this->section->fresh()->content);
    }

    public function test_repeating_a_save_whose_answer_was_lost_is_not_a_conflict(): void
    {
        $this->save('texto', 1)->assertOk();
        $this->save('texto', 1)->assertOk()->assertJsonPath('revision', 2);
    }

    public function test_sections_can_be_added_duplicated_and_reordered(): void
    {
        [$phrase, $intro, $end] = $this->ids();
        $new = $this->postJson("$this->url/secciones", ['title' => 'Visión kantiana', 'type' => 'custom', 'after' => $intro])->assertCreated()->json('id');
        $this->assertSame([$phrase, $intro, $new, $end], $this->ids());

        $this->save('original', 1);
        $copy = $this->postJson("$this->url/secciones/$intro/duplicar")->assertCreated()->assertJsonPath('title', 'Introducción (copia)')->assertJsonPath('content', $this->doc('original'))->json('id');
        $this->assertSame([$phrase, $intro, $copy, $new, $end], $this->ids());

        $order = [$end, $copy, $phrase, $new, $intro];
        $this->putJson("$this->url/orden", ['sections' => $order])->assertNoContent();
        $this->assertSame($order, $this->ids());
        $this->putJson("$this->url/orden", ['sections' => [$end, $copy]])->assertUnprocessable();
        $this->putJson("$this->url/orden", ['sections' => [$end, $copy, $phrase, $new, 999999]])->assertUnprocessable();
        $this->assertSame($order, $this->ids());
    }

    public function test_a_deleted_section_can_be_recovered(): void
    {
        $this->save('valioso', 1);
        $this->deleteJson("$this->url/secciones/{$this->section->id}")->assertNoContent();
        $this->assertNotContains($this->section->id, $this->ids());

        $this->postJson("$this->url/secciones/{$this->section->id}/recuperar")->assertOk()->assertJsonPath('content', $this->doc('valioso'));
        $this->assertContains($this->section->id, $this->ids());
    }

    public function test_the_phrase_section_cannot_be_deleted_duplicated_or_added_twice(): void
    {
        $id = $this->ids()[0];
        $this->deleteJson("$this->url/secciones/$id")->assertUnprocessable();
        $this->postJson("$this->url/secciones/$id/duplicar")->assertUnprocessable();
        $this->postJson("$this->url/secciones", ['title' => 'x', 'type' => 'central_phrase'])->assertUnprocessable();
    }

    public function test_autosave_keeps_one_copy_every_ten_minutes_and_restores_it(): void
    {
        $this->save('uno', 1);
        $this->save('dos', 2);
        $this->save('tres', 3);
        $this->travel(11)->minutes();
        $this->save('cuatro', 4);

        $versions = $this->section->versions()->get();
        $this->assertSame([$this->doc('tres'), $this->doc('uno')], $versions->pluck('content')->all());

        $this->getJson("$this->url/secciones/{$this->section->id}/versiones")->assertJsonCount(2)->assertJsonPath('1.html', '<p>uno</p>');
        $this->postJson("$this->url/secciones/{$this->section->id}/versiones/{$versions->last()->id}/recuperar")
            ->assertOk()->assertJsonPath('content', $this->doc('uno'))->assertJsonPath('revision', 6);
        $this->assertSame($this->doc('cuatro'), $this->section->versions()->first()->content);
    }

    public function test_restoring_a_document_version_brings_everything_back_and_can_be_undone(): void
    {
        $this->save('original', 1);
        $before = $this->ids();
        $this->post("$this->url/versiones")->assertRedirect();

        $this->save('cambiado', 2);
        $this->deleteJson("$this->url/secciones/{$before[2]}");
        $added = $this->postJson("$this->url/secciones", ['title' => 'Nueva', 'type' => 'custom'])->json('id');
        $this->document->update(['title' => 'Título cambiado']);
        $changed = $this->ids();

        $this->post("$this->url/versiones/{$this->document->versions()->first()->id}/recuperar")->assertRedirect($this->url);
        $this->assertSame($before, $this->ids());
        $this->assertSame('Estudio', $this->document->fresh()->title);
        $this->assertSame($this->doc('original'), $this->section->fresh()->content);
        $this->assertGreaterThan(3, $this->section->fresh()->revision);

        $undo = $this->document->versions()->first();
        $this->assertSame(VersionReason::BeforeRestore, $undo->reason);
        $this->post("$this->url/versiones/$undo->id/recuperar");
        $this->assertSame($changed, $this->ids());
        $this->assertContains($added, $this->ids());
        $this->assertSame('Título cambiado', $this->document->fresh()->title);
        $this->assertSame(['Frase'], $this->document->phrases()->pluck('text')->all());
    }

    public function test_old_automatic_copies_are_pruned(): void
    {
        foreach (range(1, VersionService::CHECKPOINTS_KEPT + 3) as $revision) {
            $this->save("texto $revision", $revision)->assertOk();
            $this->travel(11)->minutes();
        }

        $this->assertSame(VersionService::CHECKPOINTS_KEPT, $this->section->versions()->count());
    }
}
