<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Markdown;

use Closure;
use Esoul\Guidelines\GuidelinesException;

/**
 * Resolves the conditional blocks of a guideline source file for the layers a project selects.
 *
 * `<!-- when: <layer> -->` … `<!-- /when -->` keeps its lines only when the project selects the layer;
 * `<!-- when: any: <layer>, <layer> -->` keeps them when it selects at least one of the layers. A marker is the
 * whole line, outside a fenced code block; the markers themselves never reach the output. Blocks do not nest, lie
 * inside one section (no H1 or H2 heading in a block), and must name a known layer, so a typo fails the sync, the
 * check and the tests instead of dropping a rule silently.
 */
final class ConditionalBlocks
{
    private const string LAYER = '[a-z0-9][a-z0-9\/:-]*';

    /** Any text that looks like a marker: what is not a valid one is an error, never output. */
    private const string LOOKS_LIKE_MARKER = '/<!--\s*\/?when\b/';

    /**
     * @param list<string> $selected the layers of the project
     * @param Closure(string): bool $isKnown whether a layer exists in the catalog
     * @param string $file the source file, for the messages
     * @param int $lineOffset lines of the file before `$body`, for the messages
     */
    public static function resolve(string $body, array $selected, Closure $isKnown, string $file, int $lineOffset = 0): string {
        if (preg_match(self::LOOKS_LIKE_MARKER, $body) !== 1) {
            return $body;
        }

        $open = '/^<!--\s*when:\s*(?:any:\s*(' . self::LAYER . '(?:\s*,\s*' . self::LAYER . ')*)|(' . self::LAYER . '))\s*-->$/';
        $close = '/^<!--\s*\/when\s*-->$/';

        $out = [];
        $fence = null;       // [char, length] while inside a fenced block
        $block = null;       // [line of the opening marker, keep] while inside a block
        $collapse = false;   // a block was removed just before: drop a blank line that would double the one before it

        foreach (explode("\n", str_replace("\r\n", "\n", $body)) as $index => $line) {
            $number = $index + 1 + $lineOffset;
            $keep = $block === null || $block[1];

            if ($fence !== null) {
                if (preg_match('/^\s{0,3}(' . preg_quote($fence[0], '/') . '{' . $fence[1] . ',})\s*$/', $line) === 1) {
                    $fence = null;
                }
                if ($keep) {
                    $out[] = $line;
                }

                continue;
            }
            if (preg_match('/^\s{0,3}(`{3,}+(?=[^`]*$)|~{3,})/', $line, $m) === 1) {
                $fence = [$m[1][0], strlen($m[1])];
                if ($keep) {
                    $out[] = $line;
                }
                $collapse = false;

                continue;
            }

            $trimmed = trim($line);
            if (preg_match($open, $trimmed, $m) === 1) {
                if ($block !== null) {
                    throw self::error($file, $number, sprintf('a conditional block does not nest (the block of line %d is still open).', $block[0]));
                }
                $layers = preg_split('/\s*,\s*/', ($m[2] ?? '') !== '' ? $m[2] : $m[1], -1, PREG_SPLIT_NO_EMPTY);
                $layers = $layers === false ? [] : $layers;
                foreach ($layers as $layer) {
                    if ( ! $isKnown($layer)) {
                        throw self::error($file, $number, sprintf('unknown layer "%s" in a conditional block. Name a layer as in `layers` of esoul-guidelines.json (`esoul-guidelines list` shows them).', $layer));
                    }
                }
                $block = [$number, array_any($layers, static fn (string $layer): bool => in_array($layer, $selected, true))];

                continue;
            }
            if (preg_match($close, $trimmed) === 1) {
                if ($block === null) {
                    throw self::error($file, $number, '`<!-- /when -->` closes no block.');
                }
                $collapse = ! $block[1];
                $block = null;

                continue;
            }
            if (preg_match(self::LOOKS_LIKE_MARKER, $line) === 1) {
                throw self::error($file, $number, 'not a valid conditional-block marker. Write `<!-- when: <layer> -->`, `<!-- when: any: <layer>, <layer> -->` or `<!-- /when -->` alone on a line.');
            }
            if ($block !== null && preg_match('/^#{1,2} /', $line) === 1) {
                throw self::error($file, $number, sprintf('a conditional block (opened on line %d) lies inside one section and holds no H1 or H2 heading.', $block[0]));
            }

            if ($keep) {
                if ($collapse && trim($line) === '' && ($out === [] || trim($out[array_key_last($out)]) === '')) {
                    continue;
                }
                $out[] = $line;
            }
            $collapse = false;
        }

        if ($block !== null) {
            throw self::error($file, $block[0], 'the conditional block is never closed with `<!-- /when -->`.');
        }

        return implode("\n", $out);
    }

    private static function error(string $file, int $line, string $message): GuidelinesException {
        return new GuidelinesException(sprintf('%s line %d: %s', $file, $line, $message));
    }
}
