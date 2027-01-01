<?php

namespace Tests\Feature;

use App\Enums\AnalysisMode;
use App\Enums\SectionType;
use App\Models\Document;
use App\Models\PhilosophicalPerspective;
use App\Models\User;
use App\Services\AI\ContentConverter;
use App\Services\Documents\DocumentService;
use App\Services\Editor\TextExtractor;
use App\Services\Imports\ChatPrompt;
use App\Services\Imports\JsonReader;
use App\Services\Imports\StudyReader;
use Database\Seeders\PhilosophicalPerspectiveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhilosophicalPerspectiveSeeder::class);
        $this->actingAs($this->user = User::factory()->create());
    }

    private function section(string $type, string $title, string $text, array $extra = []): array
    {
        return ['type' => $type, 'title' => $title, ...$extra, 'blocks' => [['type' => 'paragraph', 'text' => $text]]];
    }

    private function study(array $extra = []): string
    {
        return json_encode([
            'title' => 'El deber y la fe pública',
            'subtitle' => 'Una reflexión',
            'template' => 'ensayo',
            'phrases' => [['text' => 'La verdad se cuida cada día', 'author' => '']],
            'sections' => [
                $this->section('introduction', 'Introducción', 'La palabra «deber» abre el camino.'),
                $this->section('philosophical_analysis', 'Visión kantiana', "Primera idea.\n\nSegunda idea con acentos: ñandú, 😀.", ['perspective' => 'kantiana']),
                $this->section('conclusions', 'Conclusiones', 'Queda una pregunta.'),
            ],
            'end' => true,
            ...$extra,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    private function read(string ...$texts): array
    {
        return app(StudyReader::class)->read($texts);
    }

    private function text(array $section): string
    {
        return app(TextExtractor::class)->text($section['content']);
    }

    private function titles(array $study): array
    {
        return array_column($study['sections'], 'title');
    }

    private function document(): Document
    {
        return app(DocumentService::class)->create($this->user, [
            'title' => 'La dignidad', 'description' => null, 'analysis_mode' => 'individual', 'phrases' => [['text' => 'Cada persona vale por sí misma']],
        ]);
    }

    private function write(Document $document, int $index, string $text): void
    {
        $document->sections[$index]->setRelation('document', $document)->forceFill(['content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]]]])->save();
    }

    public function test_the_reader_agrees_with_php_on_valid_json(): void
    {
        foreach ([JSON_UNESCAPED_UNICODE, JSON_PRETTY_PRINT, 0] as $flags) {
            $data = ['a' => 'Dijo "sí", y: "no" {x} [y]', 'b' => [1, -2.5, true, null, '', ['c' => "\\ / \n\t 😀"]], 'd' => [], 'e' => ['"', 'f, "g": 1']];
            $json = json_encode($data, $flags);
            $this->assertSame([json_decode($json, true)], app(JsonReader::class)->objects("Claro:\n$json\nListo."));
        }
    }

    public function test_every_possible_cut_is_read_and_reported(): void
    {
        $json = $this->study();
        $whole = strlen(rtrim($json, "}\n"));

        for ($length = strpos($json, '"sections"') + 20; $length < $whole; $length += 7) {
            $study = $this->read(mb_strcut($json, 0, $length));
            $this->assertFalse($study['complete'], "Cut at $length");
            $this->assertStringNotContainsString("\0", json_encode($study));
        }
    }

    public function test_it_reads_answers_with_text_around_and_common_mistakes(): void
    {
        $broken = str_replace(['«deber»', '"end": true'], ['"deber", así', '"end": true,'], $this->study());
        $study = $this->read("¡Claro! Aquí está:\n\n```json\n$broken\n```\n\n¿Quiere que cambie {algo}?");

        $this->assertTrue($study['complete']);
        $this->assertSame('El deber y la fe pública', $study['title']);
        $this->assertSame('La palabra "deber", así abre el camino.', $this->text($study['sections'][0]));
        $this->assertSame("Primera idea.\n\nSegunda idea con acentos: ñandú, 😀.", $this->text($study['sections'][1]));
    }

    public function test_sources_are_marked_and_unsafe_or_leftover_text_is_removed(): void
    {
        $study = $this->read(json_encode(['sections' => [['type' => 'rara', 'title' => 'Notas', 'blocks' => [
            ['type' => 'quotation', 'text' => 'Obra de tal modo que tu máxima sea ley', 'source' => 'Kant'],
            ['type' => 'paragraph', 'text' => 'Texto :contentReference[oaicite:0]{index=0}con【4†fuente】 restos <script>'],
            ['type' => 'inventado', 'text' => 'Se conserva'],
            ['type' => 'bullet_list', 'items' => ['uno', ['dos']]],
            ['type' => 'table', 'header' => ['A'], 'rows' => ['mala', ['1', '2']]],
            'Un párrafo suelto',
            7, null, ['type' => 'heading'],
        ]]]]));
        $text = $this->text($study['sections'][0]);

        $this->assertSame(SectionType::Custom, $study['sections'][0]['type']);
        $this->assertSame(1, $study['sections'][0]['marks']);
        $this->assertStringContainsString(ContentConverter::MARK, $text);
        $this->assertStringContainsString('Texto con restos <script>', $text);
        $this->assertStringContainsString('Se conserva', $text);
        $this->assertStringContainsString('Un párrafo suelto', $text);
    }

    public function test_a_cut_answer_is_completed_with_the_missing_sections(): void
    {
        $start = mb_strstr($this->study(), 'idea con acentos', true);
        $cut = $this->read($start);
        $this->assertFalse($cut['complete']);
        $this->assertSame([false, true], array_column($cut['sections'], 'cut'));
        $prompt = app(ChatPrompt::class)->continuation($cut);
        $this->assertStringContainsString('no debes repetirlas: «Introducción»', $prompt);
        $this->assertStringContainsString('mismo título: «Visión kantiana»', $prompt);

        $rest = json_encode(['sections' => [
            $this->section('philosophical_analysis', 'Visión de Kant', 'Entera.', ['perspective' => 'kantiana']),
            $this->section('conclusions', 'Conclusiones', 'Fin.'),
        ], 'end' => true]);
        $study = $this->read($start, "Continúo:\n```json\n$rest\n```");

        $this->assertTrue($study['complete']);
        $this->assertSame(['Introducción', 'Visión de Kant', 'Conclusiones'], $this->titles($study));
        $this->assertSame('Entera.', $this->text($study['sections'][1]));
        $this->assertSame('El deber y la fe pública', $study['title']);
    }

    public function test_an_answer_that_goes_on_from_the_same_word_is_joined(): void
    {
        [$start, $rest] = [mb_strstr($this->study(), 'gunda idea', true), mb_strstr($this->study(), 'gunda idea')];

        foreach (["```json\n$rest\n```", "Primera idea.\\n\\nSe$rest"] as $next) {
            $study = $this->read("```json\n$start", $next);
            $this->assertTrue($study['complete']);
            $this->assertSame($this->read($this->study())['sections'], $study['sections']);
        }
    }

    public function test_the_ai_can_say_that_a_part_is_missing(): void
    {
        $first = $this->study(['end' => false]);
        $this->assertFalse($this->read($first)['complete']);
        $study = $this->read($first, json_encode(['sections' => [$this->section('glossary', 'Glosario', 'Uno')], 'end' => true]));
        $this->assertTrue($study['complete']);
        $this->assertCount(4, $study['sections']);
    }

    public function test_a_wrong_paste_is_explained(): void
    {
        $prompt = $this->postJson('/documentos/importar/instrucciones', ['topic' => 'El deber', 'template' => 'ensayo', 'depth' => 'brief', 'tone' => 'plain'])->assertOk()->json('prompt');

        $this->postJson('/documentos/importar/revisar', ['texts' => [$prompt]])->assertJsonValidationErrors(['texts' => 'Pegó las instrucciones']);
        $this->postJson('/documentos/importar/revisar', ['texts' => ['Hola, {no} sé']])->assertJsonValidationErrors(['texts' => 'No se encontró el estudio']);
        $this->postJson('/documentos/importar/revisar', ['texts' => ['']])->assertUnprocessable();
        $this->postJson('/documentos/importar', ['texts' => ['{"sections": []}']])->assertJsonValidationErrors(['texts' => 'ninguna sección']);
        $this->assertDatabaseCount('documents', 0);

        // The whole conversation, instructions included.
        $this->postJson('/documentos/importar/revisar', ['texts' => ["$prompt\n\n".$this->study()]])->assertOk()->assertJsonCount(3, 'sections')->assertJsonPath('continuation', null);
    }

    public function test_the_study_prompt_lists_the_sections_of_the_template(): void
    {
        $url = '/documentos/importar/instrucciones';
        $data = ['topic' => "El deber\n\"diario\"", 'template' => 'estudio', 'depth' => 'deep', 'tone' => 'academic'];
        $this->postJson($url, $data)->assertJsonValidationErrors(['perspectives' => 'Elija al menos una perspectiva.']);

        $ids = PhilosophicalPerspective::whereIn('slug', ['kantiana', 'estoica'])->pluck('id')->all();
        $prompt = $this->postJson($url, [...$data, 'perspectives' => $ids])->assertOk()->json('prompt');
        preg_match_all('/^\d\. "type": "(\w+)"/m', $prompt, $types);
        $this->assertSame(['introduction', 'philosophical_analysis', 'philosophical_analysis', 'comparison', 'conclusions'], $types[1]);
        $this->assertStringContainsString('"perspective": "estoica"', $prompt);
        $this->assertStringContainsString('entre 700 y 1000 palabras', $prompt);
        $this->assertStringContainsString('El deber\n\"diario\"', $prompt);
    }

    public function test_several_phrases_go_to_the_prompt_and_are_stored_as_typed(): void
    {
        $phrases = [['text' => 'Dar fe es servir', 'author' => 'Yo'], ['text' => '', 'author' => ''], ['text' => "La paz\nempieza en casa", 'author' => null]];
        $data = ['template' => 'ensayo', 'depth' => 'brief', 'tone' => 'plain'];
        $url = '/documentos/importar';

        $prompt = $this->postJson("$url/instrucciones", [...$data, 'phrases' => $phrases])->assertOk()->json('prompt');
        $this->assertStringContainsString('las 2 frases del material', $prompt);
        $this->assertStringContainsString('"texto": "Dar fe es servir"', $prompt);
        $this->assertStringContainsString('La paz\nempieza en casa', $prompt);
        $this->postJson("$url/instrucciones", $data)->assertJsonValidationErrors(['phrases' => 'Escriba al menos una frase o el tema']);
        $this->postJson("$url/instrucciones", [...$data, 'phrases' => [['text' => '', 'author' => 'Kant']]])->assertUnprocessable();

        // The answer brings another phrase, but what the person typed stands.
        $answer = ['texts' => [$this->study()], 'phrases' => $phrases];
        $this->postJson("$url/revisar", $answer)->assertOk()->assertJsonPath('phrases.*.text', ['Dar fe es servir', "La paz\nempieza en casa"]);
        $this->postJson($url, $answer)->assertCreated();
        $document = Document::sole();
        $this->assertSame(['Dar fe es servir', "La paz\nempieza en casa"], $document->phrases->pluck('text')->all());
        $this->assertSame(['Yo', null], $document->phrases->pluck('author')->all());
        $this->assertSame(AnalysisMode::Integrated, $document->analysis_mode);
    }

    public function test_new_phrases_are_added_to_a_document_once_and_the_others_stay(): void
    {
        $document = $this->document();
        $base = "/documentos/$document->id/importar";
        $answer = ['texts' => [$this->study()], 'phrases' => [['text' => 'Una <b>nueva</b>', 'author' => 'Ella']]];

        $prompt = $this->postJson("$base/instrucciones", [...$answer, 'types' => ['summary'], 'depth' => 'brief', 'tone' => 'plain'])->assertOk()->json('prompt');
        $this->assertStringContainsString('"frases_nuevas"', $prompt);
        $this->assertStringContainsString('Cada persona vale por sí misma', $prompt);
        $this->postJson("$base/revisar", $answer)->assertJsonPath('phrases.*.text', ['Una <b>nueva</b>']);
        $this->assertCount(1, $document->phrases()->get());

        $html = $this->postJson($base, $answer)->assertCreated()->json('phrases');
        $this->assertStringContainsString('Una &lt;b&gt;nueva&lt;/b&gt;', $html);
        $this->postJson($base, $answer)->assertCreated();
        $this->assertSame([0, 1], $document->phrases()->pluck('position')->all());
        $this->assertSame(['Cada persona vale por sí misma', 'Una <b>nueva</b>'], $document->phrases()->pluck('text')->all());

        // Too many: neither the phrases nor the sections are stored.
        $sections = $document->sections()->count();
        $many = array_map(fn (int $n) => ['text' => "Frase $n"], range(1, 29));
        $this->postJson($base, [...$answer, 'phrases' => $many])->assertJsonValidationErrors(['phrases' => 'hasta 30 frases']);
        $this->assertSame($sections, $document->sections()->count());
        $this->assertCount(2, $document->phrases()->get());
    }

    public function test_importing_a_study_creates_a_new_draft(): void
    {
        $this->get('/documentos/importar')->assertOk()->assertSee('Copiar las instrucciones');
        $url = $this->postJson('/documentos/importar', ['texts' => [$this->study()]])->assertCreated()->json('url');
        $document = Document::sole();

        $this->assertSame("/documentos/$document->id", $url);
        $this->assertSame('academico', $document->printSettings()['style']);
        $this->assertSame(['La verdad se cuida cada día'], $document->phrases->pluck('text')->all());
        $this->assertSame(['Frase central', 'Introducción', 'Visión kantiana', 'Conclusiones'], $document->sections->pluck('title')->all());
        $this->assertSame(['kantiana'], $document->perspectives->pluck('slug')->all());
        $this->get($url)->assertOk()->assertSee('Queda una pregunta');
        $this->get("$url/vista-previa")->assertOk();
        $this->get("$url/pdf")->assertOk();
    }

    public function test_a_study_without_title_or_phrases_still_opens(): void
    {
        $url = $this->postJson('/documentos/importar', ['texts' => [json_encode(['sections' => [$this->section('introduction', 'Inicio', 'Hola')]])]])->assertCreated()->json('url');
        $this->assertSame('Estudio importado', Document::sole()->title);

        foreach (['', '/vista-previa', '/datos', '/publicar', '/pdf'] as $page) {
            $this->get($url.$page)->assertOk();
        }
    }

    public function test_sections_fill_empty_ones_and_never_replace_text(): void
    {
        $document = $this->document();
        $this->write($document, 1, 'Mi introducción');
        $base = "/documentos/$document->id";

        $prompt = $this->postJson("$base/importar/instrucciones", ['types' => ['conclusions'], 'custom' => 'El oficio', 'depth' => 'brief', 'tone' => 'plain'])->assertOk()->json('prompt');
        $this->assertStringContainsString('Mi introducción', $prompt);
        $this->assertStringContainsString('"title": "El oficio"', $prompt);
        $this->postJson("$base/importar/instrucciones", ['depth' => 'brief', 'tone' => 'plain'])->assertJsonValidationErrors('types');

        $texts = ['texts' => [$this->study()]];
        $this->postJson("$base/importar/revisar", $texts)->assertOk()->assertJsonPath('sections.*.fills', [false, false, true]);
        $this->postJson("$base/importar", [...$texts, 'after' => $document->sections[1]->id])->assertCreated()
            ->assertJsonPath('sections.*.filled', [false, false, true])->assertJsonPath('sections.2.revision', 2);

        $sections = $document->sections()->get();
        $this->assertSame(['Frase central', 'Introducción', 'Introducción', 'Visión kantiana', 'Conclusiones'], $sections->pluck('title')->all());
        $this->assertSame('Mi introducción', app(TextExtractor::class)->text($sections[1]->content));
        $this->assertSame('La dignidad', $document->fresh()->title);
        $this->assertSame(['Cada persona vale por sí misma'], $document->phrases()->pluck('text')->all());
    }

    public function test_only_who_can_edit_the_document_can_import_into_it(): void
    {
        $document = $this->document();
        $body = ['texts' => [$this->study()]];
        $this->post("/documentos/$document->id/archivar");
        $this->postJson("/documentos/$document->id/importar", $body)->assertForbidden();
        $this->post("/documentos/$document->id/reactivar");
        $this->actingAs(User::factory()->create());

        foreach (['importar', 'importar/revisar', 'importar/instrucciones'] as $path) {
            $this->postJson("/documentos/$document->id/$path", $body)->assertForbidden();
        }

        $this->assertCount(3, $document->sections()->get());
    }
}
