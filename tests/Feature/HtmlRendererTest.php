<?php

namespace Tests\Feature;

use App\Services\Editor\ContentSanitizer;
use App\Services\Editor\HtmlRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HtmlRendererTest extends TestCase
{
    private function render(array ...$nodes): string
    {
        return app(HtmlRenderer::class)->render(['type' => 'doc', 'content' => $nodes], [7 => '/imagenes/7']);
    }

    private function text(string $text, array ...$marks): array
    {
        return ['type' => 'text', 'text' => $text, 'marks' => $marks];
    }

    private function paragraph(array $attrs, array ...$content): array
    {
        return ['type' => 'paragraph', 'attrs' => $attrs, 'content' => $content];
    }

    public function test_every_supported_format(): void
    {
        $p = $this->paragraph([], $this->text('a'));

        $this->assertSame('<p style="text-align:center;line-height:1.5;margin-left:4em">a</p>', $this->render($this->paragraph(['textAlign' => 'center', 'lineHeight' => '1.5', 'indent' => 2], $this->text('a'))));
        $this->assertSame('<h4 class="subheading-1">T</h4><h5 class="subheading-2">t</h5>', $this->render(
            ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => [$this->text('T')]], ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [$this->text('t')]]));
        $this->assertSame('<p><s><u><em><strong>a</strong></em></u></s><br></p>', $this->render($this->paragraph([], $this->text('a', ['type' => 'bold'], ['type' => 'italic'], ['type' => 'underline'], ['type' => 'strike']), ['type' => 'hardBreak'])));
        $this->assertSame('<p><span style="color:#205d50;background-color:#fbeeb0;font-family:&#039;Times New Roman&#039;;font-size:calc(var(--pt) * 18)">a</span></p>',
            $this->render($this->paragraph([], $this->text('a', ['type' => 'textStyle', 'attrs' => ['color' => '#205D50', 'backgroundColor' => '#fbeeb0', 'fontFamily' => 'Times New Roman', 'fontSize' => '18']]))));
        $this->assertSame('<ol start="3"><li><p>a</p><ul><li><p>a</p></li></ul></li></ol>', $this->render(['type' => 'orderedList', 'attrs' => ['start' => 3], 'content' => [['type' => 'listItem', 'content' => [$p, ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$p]]]]]]]]));
        $this->assertSame('<blockquote><p>a</p></blockquote><hr>', $this->render(['type' => 'blockquote', 'content' => [$p]], ['type' => 'horizontalRule']));
        $this->assertSame('<div class="table-wrap"><table><tbody><tr><th colspan="2"><p>a</p></th></tr><tr><td><p>a</p></td><td><p><br></p></td></tr></tbody></table></div>', $this->render(['type' => 'table', 'content' => [
            ['type' => 'tableRow', 'content' => [['type' => 'tableHeader', 'attrs' => ['colspan' => 2], 'content' => [$p]]]],
            ['type' => 'tableRow', 'content' => [['type' => 'tableCell', 'content' => [$p]], ['type' => 'tableCell']]],
        ]]));
        $this->assertSame('<img src="/imagenes/7" alt="Una &quot;foto&quot;">', $this->render(['type' => 'image', 'attrs' => ['assetId' => 7, 'alt' => 'Una "foto"']]));
        $this->assertStringContainsString('<a href="https://ejemplo.com/?a=1&amp;b=2"', $this->render($this->paragraph([], $this->text('a', ['type' => 'link', 'attrs' => ['href' => 'https://ejemplo.com/?a=1&b=2']]))));
    }

    #[DataProvider('hostile')]
    public function test_hostile_content_is_removed(array $node, string $expected): void
    {
        $this->assertSame($expected, $this->render($node));
    }

    public static function hostile(): array
    {
        $text = fn (array $mark) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'a', 'marks' => [$mark]]]];
        $link = fn (mixed $href) => $text(['type' => 'link', 'attrs' => ['href' => $href]]);
        $empty = '<p><br></p>';

        return [
            'html in text' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => '<script>alert(1)</script>']]], '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>'],
            'javascript link' => [$link('javascript:alert(1)'), '<p>a</p>'],
            'mixed case' => [$link('JaVaScRiPt:alert(1)'), '<p>a</p>'],
            'tab in scheme' => [$link("java\tscript:alert(1)"), '<p>a</p>'],
            'data link' => [$link('data:text/html,x'), '<p>a</p>'],
            'array link' => [$link(['x']), '<p>a</p>'],
            'css in color' => [$text(['type' => 'textStyle', 'attrs' => ['color' => '#fff;background:url(x)', 'fontFamily' => "x';}"]]), '<p>a</p>'],
            'css in alignment' => [['type' => 'paragraph', 'attrs' => ['textAlign' => 'left;x:y', 'lineHeight' => ['1'], 'indent' => 'x']], $empty],
            'unknown node' => [['type' => 'iframe', 'attrs' => ['src' => 'https://x']], $empty],
            'foreign image' => [['type' => 'image', 'attrs' => ['assetId' => 8, 'src' => 'https://x/y.png']], $empty],
            'broken structure' => [['type' => 'table', 'content' => 'x'], $empty],
        ];
    }

    public function test_very_deep_content_is_cut(): void
    {
        $node = ['type' => 'paragraph'];
        for ($i = 0; $i < 200; $i++) {
            $node = ['type' => 'blockquote', 'content' => [$node]];
        }

        $this->assertLessThan(30, substr_count($this->render($node), '<blockquote>'));
    }

    public function test_sanitizing_twice_changes_nothing(): void
    {
        $sanitizer = app(ContentSanitizer::class);
        $once = $sanitizer->sanitize(['type' => 'doc', 'content' => [$this->paragraph(['indent' => 9, 'textAlign' => 'left'], $this->text('a', ['type' => 'bold']))]]);

        $this->assertSame($once, $sanitizer->sanitize($once));
    }
}
