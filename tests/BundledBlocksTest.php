<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Tests;

use Esoul\Guidelines\Layer\LayerRepository;
use Esoul\Guidelines\Markdown\ConditionalBlocks;
use Esoul\Guidelines\Merge\Merger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The conditional blocks of the bundled layers: every block is valid, and a project sees only its own framework's. */
final class BundledBlocksTest extends TestCase
{
    public function test_every_block_of_every_bundled_layer_is_valid_and_names_a_bundled_layer(): void {
        $repository = LayerRepository::bundled();
        $blocks = 0;
        foreach ($repository->layers() as $layer) {
            foreach ($repository->files($layer) as $file) {
                $blocks += substr_count($file->body, '<!-- when:');
                // Throws on an unknown layer, a nested or unclosed block, a malformed marker.
                $resolved = ConditionalBlocks::resolve($file->body, $repository->layers(), $repository->has(...), $file->relativePath, $file->lineOffset);
                self::assertDoesNotMatchRegularExpression('/<!--\s*\/?when\b/', $resolved, $file->relativePath);
            }
        }
        self::assertGreaterThan(0, $blocks);
    }

    /** @return iterable<string, array{list<string>, list<string>, list<string>}> layers, text the frontend has, text it has not */
    public static function stacks(): iterable {
        yield 'Laravel, Inertia and the own design system' => [
            ['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', 'package/design-system'],
            ['`resources/css/app.css`', '`resources/css/tokens.css`', '`@/design-system` (`<js-root>/design-system/index.ts`)', '`resources/js/design-system/` holds', './ui/AppDialog/AppDialog.vue'],
            ['assets/css/app.css', 'assets/css/tokens.css', 'src/styles/global.css', 'src/styles/tokens.css', 'src/components/ui/index.ts', 'src/components/ui/vue.ts', 'scoped styles follow'],
        ];
        yield 'LSR and the own design system' => [
            ['framework/lsr', 'package/inertia-vue', 'package/design-system'],
            ['`assets/css/app.css`', '`assets/css/tokens.css`', '`@/design-system` (`<js-root>/design-system/index.ts`)', '`assets/js/design-system/` holds'],
            ['resources/js/design-system/', 'resources/css/app.css', 'resources/css/tokens.css', 'src/styles/global.css', 'src/components/ui/index.ts', 'src/components/ui/vue.ts'],
        ];
        yield 'Astro and the own design system' => [
            ['framework/astro', 'package/design-system'],
            ['`src/styles/global.css`', '`src/styles/tokens.css`', '`src/components/ui/index.ts`', 'src/components/ui/vue.ts', "Scope by name, not by compiler"],
            ['resources/css/app.css', 'assets/css/app.css', 'assets/css/tokens.css', '@/design-system', './ui/AppDialog/AppDialog.vue', 'src/components/ui/vue/'],
        ];
        yield 'Laravel, Inertia and Tailwind' => [
            ['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', 'package/tailwind-shadcn'],
            ['configured CSS-first in `resources/css/app.css`', 'Global CSS is limited to tokens'],
            ['@tailwindcss/vite', 'assets/css/tailwind.css', 'src/styles/global.css', 'No arbitrary values', 'class-sorting', 'new-york'],
        ];
        yield 'LSR and Tailwind' => [
            ['framework/lsr', 'package/inertia-vue', 'package/tailwind-shadcn'],
            ['`assets/css/tailwind.css`', 'runs through `@tailwindcss/vite`', 'Tailwind class-sorting plugin', 'style `new-york`'],
            ['configured CSS-first', 'resources/css/app.css', 'src/styles/global.css', 'No arbitrary values', 'plain **`@theme`**'],
        ];
        yield 'Astro and Tailwind' => [
            ['framework/astro', 'package/tailwind-shadcn'],
            ['`src/styles/global.css`', '**No arbitrary values**', 'legacy `@astrojs/tailwind`'],
            ['configured CSS-first', 'assets/css/tailwind.css', 'class-sorting', 'new-york'],
        ];
    }

    /**
     * @param list<string> $layers
     * @param list<string> $has
     * @param list<string> $hasNot
     */
    #[DataProvider('stacks')]
    public function test_a_project_sees_only_the_blocks_of_its_framework(array $layers, array $has, array $hasNot): void {
        $repository = LayerRepository::bundled();
        $byName = [];
        foreach (['general', ...$layers] as $layer) {
            foreach ($repository->files($layer) as $file) {
                $byName[$file->name][] = $file;
            }
        }
        $output = array_map(static fn (array $sources): string => new Merger()->merge($sources, ['general', ...$layers])->markdown, $byName);

        foreach ($output as $name => $markdown) {
            self::assertDoesNotMatchRegularExpression('/<!--\s*\/?when\b/', $markdown, $name . ': a marker is rendered');
            self::assertDoesNotMatchRegularExpression('/^- \*\*(?:Laravel|LSR|Astro)\.\*\* /m', $markdown, $name . ': a framework label is left');
        }
        foreach ($has as $text) {
            self::assertStringContainsString($text, $output['frontend'], $text);
        }
        foreach ($hasNot as $text) {
            self::assertStringNotContainsString($text, $output['frontend'], $text);
        }
    }
}
