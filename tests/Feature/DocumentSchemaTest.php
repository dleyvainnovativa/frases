<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\SectionType;
use App\Models\Document;
use App\Models\PhilosophicalPerspective;
use App\Models\User;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_document_holds_several_phrases_perspectives_and_sections(): void
    {
        $this->seed();
        $document = Document::factory()->create();
        $document->phrases()->create(['text' => 'Segunda', 'position' => 2]);
        $document->phrases()->create(['text' => 'Primera', 'position' => 1]);
        $document->perspectives()->attach(PhilosophicalPerspective::pluck('id')->take(3));
        $section = $document->sections()->create(['title' => 'Introducción', 'type' => SectionType::Introduction]);

        $document = $document->fresh();
        $this->assertSame(['Primera', 'Segunda'], $document->phrases->pluck('text')->all());
        $this->assertCount(3, $document->perspectives);
        $this->assertSame('doc', $section->fresh()->content['type']);
        $this->assertSame(1, $section->fresh()->revision);
    }

    public function test_the_seeder_creates_nine_perspectives_and_keeps_later_edits(): void
    {
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        PhilosophicalPerspective::where('slug', 'kantiana')->update(['name' => 'Editada']);
        $this->seed(PhilosophicalPerspectiveSeeder::class);

        $this->assertSame(9, PhilosophicalPerspective::enabled()->count());
        $this->assertSame('Editada', PhilosophicalPerspective::where('slug', 'kantiana')->value('name'));
    }

    public function test_a_perspective_in_use_cannot_be_deleted(): void
    {
        $this->seed();
        $perspective = PhilosophicalPerspective::first();
        Document::factory()->create()->perspectives()->attach($perspective);

        $this->expectException(QueryException::class);
        $perspective->delete();
    }

    public function test_status_transitions(): void
    {
        $this->assertTrue(DocumentStatus::Draft->canTransitionTo(DocumentStatus::InReview));
        $this->assertTrue(DocumentStatus::Archived->canTransitionTo(DocumentStatus::Draft));
        $this->assertFalse(DocumentStatus::Archived->canTransitionTo(DocumentStatus::InReview));
    }

    public function test_document_permissions(): void
    {
        $document = Document::factory()->create();
        $stranger = User::factory()->create();
        $reviewer = User::factory()->reviewer()->create();
        $admin = User::factory()->administrator()->create();

        $this->assertTrue($document->user->can('update', $document));
        $this->assertFalse($stranger->can('view', $document));
        $this->assertFalse($reviewer->can('view', $document));
        $this->assertTrue($admin->can('update', $document));

        $document->forceFill(['status' => DocumentStatus::InReview])->save();
        $this->assertTrue($reviewer->can('view', $document));
        $this->assertFalse($reviewer->can('update', $document));
        $this->assertFalse($stranger->can('view', $document));
    }

    public function test_the_list_shows_only_the_users_own_documents(): void
    {
        $mine = Document::factory()->create(['title' => 'Mi estudio']);
        Document::factory()->create(['title' => 'Estudio ajeno']);

        $this->actingAs($mine->user)->get('/documentos')->assertSee('Mi estudio')->assertSee('Borrador')->assertDontSee('Estudio ajeno');
    }
}
