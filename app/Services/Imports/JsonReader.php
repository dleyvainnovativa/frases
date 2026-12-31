<?php

namespace App\Services\Imports;

/**
 * Reads the JSON objects inside a text copied from a chat. json_decode() rejects
 * the whole answer for one stray quote or when it was cut off; this reader keeps
 * what arrived and marks each object that did not end with the CUT key.
 */
class JsonReader
{
    public const CUT = "\0cut";

    private const MAX_DEPTH = 40;

    /** White space, also the kinds that web pages add when copying. */
    private const SPACE = '(?:\s|\xC2\xA0|\xE2\x80\x8B|\xEF\xBB\xBF)*';

    private string $text;

    private int $at;

    private bool $cut;

    /** @return array<array> The outermost objects, in order */
    public function objects(string $text): array
    {
        $this->text = $text;
        $this->at = 0;
        $found = [];

        while (($start = strpos($text, '{', $this->at)) !== false) {
            $this->at = $start;

            if (! $this->looksAt('\{'.self::SPACE.'["}]')) {
                $this->at++;

                continue;
            }

            $this->cut = false;
            $found[] = $this->object(0);
        }

        return $found;
    }

    private function value(string $container, int $depth): mixed
    {
        $this->skipSpace();
        $char = $this->text[$this->at] ?? null;

        if ($char === null || $depth > self::MAX_DEPTH) {
            $this->cut = true;

            return null;
        }

        return match ($char) {
            '{' => $this->object($depth),
            '[' => $this->list($depth),
            '"' => $this->string($container),
            default => $this->literal(),
        };
    }

    private function object(int $depth): array
    {
        $this->at++;
        $object = [];

        while (true) {
            $this->skipSpace();
            $char = $this->text[$this->at] ?? null;

            if ($char === '}') {
                $this->at++;

                return $object;
            }

            if ($char === ']') {
                return $object; // Its own closing brace is missing.
            }

            if ($char === '"') {
                $key = $this->string('key');
                $this->skipSpace();

                if (($this->text[$this->at] ?? null) === ':') {
                    $this->at++;
                    $object[$key] = $this->value('object', $depth + 1);
                }
            } elseif ($char !== null) {
                $this->at++;
            }

            if ($char === null || $this->cut) {
                $this->cut = true;

                return [...$object, self::CUT => true];
            }
        }
    }

    private function list(int $depth): array
    {
        $this->at++;
        $list = [];

        while (true) {
            $this->skipSpace();
            $char = $this->text[$this->at] ?? null;

            if ($char === ']') {
                $this->at++;

                return $list;
            }

            if ($char === null || $this->cut) {
                $this->cut = true;

                return $list;
            }

            if ($char === '}') {
                return $list; // Its own closing bracket is missing.
            }

            if ($char === ',' || $char === ':') {
                $this->at++;
            } else {
                $list[] = $this->value('list', $depth + 1);
            }
        }
    }

    private function string(string $container): string
    {
        $this->at++;
        $string = '';

        while (true) {
            $length = strcspn($this->text, '"\\', $this->at);
            $string .= substr($this->text, $this->at, $length);
            $this->at += $length;
            $char = $this->text[$this->at] ?? null;

            if ($char === null) {
                $this->cut = true;

                return $string;
            }

            if ($char === '\\') {
                $string .= $this->escape();
            } elseif ($this->closes($container)) {
                $this->at++;

                return $string;
            } else {
                // A quotation mark that the AI forgot to escape.
                $string .= '"';
                $this->at++;
            }
        }
    }

    /** Whether the quote at the current place ends the string, judging by what follows it. */
    private function closes(string $container): bool
    {
        $space = self::SPACE;
        $key = "\"[^\"\\n]{0,40}(?:\"$space(?::|\\z)|\\z)";

        return $this->looksAt('"'.$space.match ($container) {
            'key' => '(?::|\z)',
            'object' => "(?:[}\\]]|\\z|$key|,$space(?:$key|}|\\z))",
            'list' => "(?:[\\]}]|\\z|,$space(?:[\"\\[{\\]]|\\z))",
        });
    }

    private function escape(): string
    {
        if (preg_match('/\G\\\\u([dD][89abAB]..)\\\\u([dD][c-fC-F]..)|\G\\\\u([0-9a-fA-F]{4})/', $this->text, $match, 0, $this->at)) {
            $this->at += strlen($match[0]);

            return (string) json_decode('"'.$match[0].'"');
        }

        $char = $this->text[$this->at + 1] ?? '';
        $this->at += 1 + strlen($char);

        return match ($char) {
            'n' => "\n",
            't' => "\t",
            'r', 'b', 'f' => '',
            default => $char,
        };
    }

    private function literal(): mixed
    {
        preg_match('/\G[^\s,:\]}]+/', $this->text, $match, 0, $this->at);
        $word = $match[0] ?? '';
        $this->at += max(1, strlen($word));

        return json_decode($word);
    }

    private function skipSpace(): void
    {
        preg_match('/\G'.self::SPACE.'/', $this->text, $match, 0, $this->at);
        $this->at += strlen($match[0]);
    }

    private function looksAt(string $pattern): bool
    {
        return preg_match("/\\G$pattern/", $this->text, $match, 0, $this->at) === 1;
    }
}
