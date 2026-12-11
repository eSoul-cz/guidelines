<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Tests;

use Esoul\Guidelines\Layer\SourceFile;
use Esoul\Guidelines\Markdown\ConditionalBlocks;
use Esoul\Guidelines\Merge\Merger;
use PHPUnit\Framework\Attributes\DataProvider;

/** `<!-- when: <layer> -->` blocks: resolved for the project's layers in the merge, sync and check. */
final class ConditionalBlocksTest extends TestCase
{
    private const array KNOWN = ['general', 'framework/laravel', 'framework/lsr', 'framework/astro', 'package/x'];

    public function test_a_block_is_kept_for_a_selected_layer_and_removed_for_another_and_the_markers_never_remain(): void {
        $body = "# T\n\n## Rules\n\n- always\n<!-- when: framework/laravel -->\n- laravel only\n<!-- /when -->\n<!-- when: framework/astro -->\n- astro only\n<!-- /when -->\n- last\n";

        $laravel = $this->merge($body, ['general', 'framework/laravel']);
        self::assertStringContainsString("- always\n- laravel only\n- last", $laravel, 'a kept block joins the list around it');
        self::assertStringNotContainsString('astro only', $laravel);
        self::assertStringNotContainsString('when', $laravel);

        $astro = $this->merge($body, ['general', 'framework/astro']);
        self::assertStringContainsString("- always\n- astro only\n- last", $astro);
        self::assertStringNotContainsString('laravel only', $astro);

        $none = $this->merge($body, ['general']);
        self::assertStringContainsString("- always\n- last", $none);
        self::assertStringNotContainsString('<!--', $none);
    }

    public function test_any_keeps_the_block_when_at_least_one_of_the_layers_is_selected(): void {
        $body = "# T\n\n## Rules\n\n<!-- when: any: framework/laravel, framework/lsr -->\nVue stack.\n<!-- /when -->\n";

        self::assertStringContainsString('Vue stack.', $this->merge($body, ['general', 'framework/lsr']));
        self::assertStringContainsString('Vue stack.', $this->merge($body, ['general', 'framework/laravel', 'framework/astro']));
        self::assertStringNotContainsString('Vue stack.', $this->merge($body, ['general', 'framework/astro']));
        self::assertStringNotContainsString('any', $this->merge($body, ['general', 'framework/lsr']));
    }

    public function test_the_projects_layers_decide_not_the_layers_that_ship_the_file(): void {
        $body = "# T\n\n## Rules\n\n<!-- when: framework/astro -->\nAstro rule.\n<!-- /when -->\n";
        $sources = [new SourceFile('general', 'testing', 'general/testing.md', [], $body, 'h')];

        $merger = new Merger();
        self::assertStringNotContainsString('Astro rule.', $merger->merge($sources)->markdown, 'by default the layers of the sources');
        self::assertStringContainsString('Astro rule.', $merger->merge($sources, ['general', 'framework/astro'], static fn (): bool => true)->markdown);
    }

    public function test_a_removed_block_between_paragraphs_leaves_one_blank_line(): void {
        $body = "# T\n\n## Rules\n\nBefore.\n\n<!-- when: package/x -->\nHidden.\n\nHidden too.\n<!-- /when -->\n\nAfter.\n";

        self::assertStringContainsString("Before.\n\nAfter.", $this->merge($body, ['general']));
    }

    public function test_a_block_in_the_intro_and_a_marker_inside_a_fenced_block(): void {
        $body = "# T\n\n<!-- when: package/x -->\nIntro for x.\n<!-- /when -->\n\n## Rules\n\n```md\n<!-- when: package/x -->\nexample\n<!-- /when -->\n```\n";

        $without = $this->merge($body, ['general']);
        self::assertStringNotContainsString('Intro for x.', $without);
        self::assertStringContainsString("```md\n<!-- when: package/x -->\nexample\n<!-- /when -->\n```", $without, 'a fenced marker is text');
        self::assertStringContainsString('Intro for x.', $this->merge($body, ['general', 'package/x']));
    }

    public function test_a_line_of_inline_code_in_triple_backticks_opens_no_fence(): void {
        $body = "# T\n\n## Rules\n\n```example```\n\n<!-- when: package/x -->\nOnly for x.\n<!-- /when -->\n";

        $without = $this->merge($body, ['general']);
        self::assertStringNotContainsString('Only for x.', $without, 'the block after inline code is still resolved');
        self::assertStringNotContainsString('when:', $without);
        self::assertStringContainsString('```example```', $without);
        self::assertStringContainsString('Only for x.', $this->merge($body, ['general', 'package/x']));
    }

    public function test_blocks_inside_a_section_that_a_later_layer_replaces_are_resolved_and_validated_first(): void {
        $base = new SourceFile('general', 'testing', 'general/testing.md', [], "# T\n\n## Rules\n\n<!-- when: package/x -->\nBase x.\n<!-- /when -->\nBase.\n", 'h');
        $later = new SourceFile('framework/laravel', 'testing', 'framework/laravel/testing.md', [], "# T\n\n## Rules\n\n<!-- replace: general -->\n<!-- when: framework/laravel -->\nLaravel replacement.\n<!-- /when -->\n<!-- when: package/x -->\nNo x here.\n<!-- /when -->\n", 'h');

        $merged = new Merger()->merge([$base, $later], ['general', 'framework/laravel'], static fn (string $layer): bool => in_array($layer, self::KNOWN, true))->markdown;

        self::assertStringContainsString("<!-- from: framework/laravel -->\nLaravel replacement.", $merged);
        self::assertStringNotContainsString('Base', $merged);
        self::assertStringNotContainsString('No x here.', $merged);
        self::assertStringNotContainsString('when', $merged);

        $typo = new SourceFile('general', 'testing', 'general/testing.md', [], "# T\n\n## Rules\n\n<!-- when: package/typo -->\nBase.\n<!-- /when -->\n", 'h');
        $this->assertFailsWith('general/testing.md line 5: unknown layer "package/typo"', fn (): mixed => new Merger()->merge([$typo, $later], ['general', 'framework/laravel'], static fn (string $layer): bool => in_array($layer, self::KNOWN, true)));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidBlocks(): iterable {
        yield 'unknown layer' => ["## A\n\n<!-- when: package/typo -->\nx\n<!-- /when -->\n", 'line 3: unknown layer "package/typo"'];
        yield 'unknown layer in any' => ["## A\n\n<!-- when: any: package/x, framework/larvel -->\nx\n<!-- /when -->\n", 'unknown layer "framework/larvel"'];
        yield 'nested block' => ["## A\n\n<!-- when: package/x -->\n<!-- when: framework/lsr -->\nx\n<!-- /when -->\n<!-- /when -->\n", 'line 4: a conditional block does not nest'];
        yield 'never closed' => ["## A\n\n<!-- when: package/x -->\nx\n", 'line 3: the conditional block is never closed'];
        yield 'closes nothing' => ["## A\n\nx\n<!-- /when -->\n", 'line 4: `<!-- /when -->` closes no block'];
        yield 'plain with two layers' => ["## A\n\n<!-- when: package/x, framework/lsr -->\nx\n<!-- /when -->\n", 'not a valid conditional-block marker'];
        yield 'misspelled keyword' => ["## A\n\n<!-- when package/x -->\nx\n<!-- /when -->\n", 'not a valid conditional-block marker'];
        yield 'marker after text' => ["## A\n\nx <!-- /when -->\n", 'line 3: not a valid conditional-block marker'];
        yield 'heading in a block' => ["## A\n\n<!-- when: package/x -->\n## B\n<!-- /when -->\n", 'line 4: a conditional block (opened on line 3) lies inside one section'];
    }

    #[DataProvider('invalidBlocks')]
    public function test_an_invalid_block_fails_with_the_file_and_line(string $body, string $message): void {
        $this->assertFailsWith($message, fn (): string => ConditionalBlocks::resolve($body, ['general'], static fn (string $layer): bool => in_array($layer, self::KNOWN, true), 'general/testing.md'));
    }

    public function test_sync_and_check_fail_on_an_unknown_layer_and_write_nothing(): void {
        $this->layer('general', 'testing.md', "---\ntitle: Testing\n---\n# Project guidelines - Testing\n\n## Rules\n\n<!-- when: framework/larvel -->\nTypo.\n<!-- /when -->\n");
        $this->layer('framework/laravel', 'tools.md', "---\ntitle: Tools\n---\n# Project guidelines - Tools\n\n## Versions\n\nPHP.\n");
        $this->config('{"layers": ["general", "framework/laravel"]}');

        $sync = $this->run_('sync');
        self::assertSame(1, $sync->getStatusCode());
        self::assertStringContainsString('general/testing.md line 8: unknown layer "framework/larvel"', $this->flat($sync->getDisplay()));
        self::assertFileDoesNotExist($this->project . '/docs/project_guidelines/testing.md');

        $check = $this->run_('check');
        self::assertSame(1, $check->getStatusCode());
        self::assertStringContainsString('unknown layer "framework/larvel"', $this->flat($check->getDisplay()));
    }

    public function test_sync_renders_the_blocks_of_the_projects_layers_and_check_follows_a_change_of_layers(): void {
        $this->layer('general', 'testing.md', "---\ntitle: Testing\n---\n# Project guidelines - Testing\n\n## Rules\n\n- always\n<!-- when: framework/laravel -->\n- laravel\n<!-- /when -->\n<!-- when: any: framework/lsr, framework/astro -->\n- lsr or astro\n<!-- /when -->\n");
        $this->layer('framework/laravel', 'tools.md', "---\ntitle: Tools\n---\n# Project guidelines - Tools\n\n## Versions\n\nPHP.\n");
        $this->layer('framework/lsr', 'tools.md', "---\ntitle: Tools\n---\n# Project guidelines - Tools\n\n## Versions\n\nPHP.\n");
        $this->layer('framework/astro', 'tools.md', "---\ntitle: Tools\n---\n# Project guidelines - Tools\n\n## Versions\n\nNode.\n");
        $this->config('{"layers": ["general", "framework/laravel"]}');

        self::assertSame(0, $this->run_('sync')->getStatusCode());
        $testing = $this->read('docs/project_guidelines/testing.md');
        self::assertStringContainsString("- always\n- laravel\n", $testing);
        self::assertStringNotContainsString('lsr or astro', $testing);
        self::assertStringNotContainsString('<!-- when', $testing);
        self::assertStringNotContainsString('<!-- /when', $testing);
        self::assertSame(0, $this->run_('check')->getStatusCode());

        $this->config('{"layers": ["general", "framework/lsr"]}');
        $outdated = $this->run_('check');
        self::assertSame(1, $outdated->getStatusCode());

        self::assertSame(0, $this->run_('sync')->getStatusCode());
        self::assertStringContainsString("- always\n- lsr or astro\n", $this->read('docs/project_guidelines/testing.md'));
        self::assertSame(0, $this->run_('check')->getStatusCode());
    }

    /** @param list<string> $selected */
    private function merge(string $body, array $selected): string {
        return new Merger()->merge(
            [new SourceFile('general', 'testing', 'general/testing.md', [], $body, 'h')],
            $selected,
            static fn (string $layer): bool => in_array($layer, self::KNOWN, true),
        )->markdown;
    }

    private function flat(string $text): string {
        return (string) preg_replace('/\s+/', ' ', $text);
    }
}
