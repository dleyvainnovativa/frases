<?php

namespace Tests\Feature;

use App\Services\AI\ContentConverter;
use App\Services\Editor\HtmlRenderer;
use App\Services\Editor\TextExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentConverterTest extends TestCase
{
    private function html(array ...$blocks): string
    {
        return app(HtmlRenderer::class)->render(app(ContentConverter::class)->toEditor($blocks, ['El respeto a la dignidad de cada persona nos engrandece.']));
    }

    private function paragraph(string $text): string
    {
        return $this->html(['type' => 'paragraph', 'basis' => 'interpretation', 'text' => $text]);
    }

    public function test_every_block(): void
    {
        $this->assertSame('<p>Uno <strong>dos</strong> y <em>tres</em></p><p>Cuatro</p>', $this->paragraph("Uno **dos** y *tres*\n\nCuatro"));
        $this->assertSame('<h4 class="subheading-1">T</h4><ol><li><p>a</p></li></ol><ul><li><p>b</p></li></ul>', $this->html(
            ['type' => 'heading', 'level' => 1, 'text' => 'T'], ['type' => 'ordered_list', 'items' => ['a']], ['type' => 'bullet_list', 'items' => ['b']]));
        $this->assertSame('<div class="table-wrap"><table><tbody><tr><th><p>A</p></th><th><p>B</p></th></tr><tr><td><p>1</p></td><td><p><br></p></td></tr></tbody></table></div>',
            $this->html(['type' => 'table', 'header' => ['A', 'B'], 'rows' => [['1']]]));
        $this->assertSame('<p>&lt;script&gt;x&lt;/script&gt;</p>', $this->paragraph('<script>x</script>'));
        $this->assertStringContainsString('<em>Ética nicomáquea</em>', $this->html(['type' => 'reference', 'author' => 'Aristóteles', 'work' => 'Ética nicomáquea', 'relevance' => 'Trata la virtud.']));
    }

    #[DataProvider('citations')]
    public function test_what_needs_checking_is_marked(string $text, bool $marked): void
    {
        $this->assertSame($marked, str_contains($this->paragraph($text), ContentConverter::MARK), $text);
    }

    public static function citations(): array
    {
        return [
            ['El Catecismo lo enseña en el n. 1700.', true],
            ['Así lo dice CEC 1700.', true],
            ['Véase la p. 45 de esa obra.', true],
            ['Según Gn 1, 27, Dios creó al hombre.', true],
            ['Kant escribió: «Obra de tal modo que uses a la humanidad siempre como un fin».', true],
            ['El autor afirma que «el respeto a la dignidad de cada persona nos engrandece».', false],
            ['La noción de «buena voluntad» es central.', false],
            ['En 1785 Kant publicó la Fundamentación.', false],
            ['Hay 3 razones para sostenerlo.', false],
        ];
    }

    public function test_quotations_and_references_are_marked_except_the_authors_own_phrase(): void
    {
        $quote = fn (string $text) => $this->html(['type' => 'quotation', 'text' => $text, 'source' => 'Obra']);

        $this->assertStringContainsString(ContentConverter::MARK, $quote('Pienso, luego existo'));
        $this->assertStringNotContainsString(ContentConverter::MARK, $quote('«El respeto a la dignidad de cada persona nos engrandece»'));
        $this->assertStringContainsString(ContentConverter::MARK, $this->html(['type' => 'reference', 'author' => '', 'work' => 'Obra', 'relevance' => '']));
    }

    public function test_blank_content_is_recognized(): void
    {
        $extractor = app(TextExtractor::class);

        $this->assertTrue($extractor->isBlank(['type' => 'doc', 'content' => [['type' => 'paragraph'], ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => ' ']]]]]));
        $this->assertFalse($extractor->isBlank(['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['assetId' => 1, 'alt' => '']]]]));
    }
}
