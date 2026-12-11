<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Tests;

use Esoul\Guidelines\Layer\LayerRepository;
use Esoul\Guidelines\Markdown\Document;
use Esoul\Guidelines\Merge\Merger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The bundled `package/tailwind-shadcn` layer and the styling-neutral layers around it: the framework and package layers
 * hold no Tailwind or shadcn-vue rule, and a project gets those rules only with the layer of its styling system.
 */
final class TailwindShadcnLayerTest extends TestCase
{
    private const string TAILWIND = 'package/tailwind-shadcn';

    private const string DESIGN_SYSTEM = 'package/design-system';

    /** Layers that name no styling system: the Filament and Lunar layers are about the panel, which keeps Tailwind, and the React layer is a styling system of its own. */
    private const array NEUTRAL = [
        'framework/laravel',
        'framework/lsr',
        'framework/astro',
        'package/inertia-vue',
        'package/laravel-inertia',
        'package/i18n',
        'package/lsr-cqrs',
        'package/mariadb',
        'package/postgres',
        'package/mutation-testing',
        'package/test-evidence',
    ];

    /** What marks a Tailwind or shadcn-vue rule. */
    private const string STYLING_RULE = '/tailwind|shadcn|components\.json|\bcn\(\)|@theme|reka/i';

    /** The pointer a neutral layer may carry: it names the two styling layers without stating a rule of either. */
    private const string POINTER = '#package/(?:design-system|tailwind-shadcn)#';

    /** @return iterable<string, array{list<string>}> the stacks a project has (its framework and package layers, without a styling layer) */
    public static function stacks(): iterable {
        yield 'Laravel with Inertia and Vue' => [['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia']];
        yield 'Laravel with Inertia, Vue and i18n' => [['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', 'package/i18n']];
        yield 'LSR with Inertia' => [['framework/lsr', 'package/inertia-vue']];
        yield 'Astro' => [['framework/astro']];
    }

    public function test_the_layer_follows_the_layers_it_adds_to_and_the_other_styling_layer_in_the_catalog(): void {
        $layers = LayerRepository::bundled()->layers();

        self::assertContains(self::TAILWIND, $layers);
        foreach (['package/inertia-vue', 'package/laravel-inertia', 'package/filament', 'package/i18n', self::DESIGN_SYSTEM] as $other) {
            self::assertLessThan(array_search(self::TAILWIND, $layers, true), array_search($other, $layers, true), $other);
        }
    }

    public function test_the_neutral_layers_name_no_tailwind_or_shadcn_rule(): void {
        $repository = LayerRepository::bundled();
        foreach (self::NEUTRAL as $layer) {
            foreach ($repository->files($layer) as $file) {
                self::assertDoesNotMatchRegularExpression(self::STYLING_RULE, is_string($summary = $file->frontmatter['summary'] ?? '') ? $summary : '', sprintf('%s/%s.md summary', $layer, $file->name));
                self::assertDoesNotMatchRegularExpression(self::STYLING_RULE, (string) preg_replace(self::POINTER, '', $file->body), sprintf('%s/%s.md', $layer, $file->name));
            }
        }
    }

    /** @param list<string> $stack */
    #[DataProvider('stacks')]
    public function test_a_design_system_project_gets_no_tailwind_or_shadcn_rule_from_the_neutral_layers(array $stack): void {
        $output = $this->render($stack);

        // The neutral stack is clean ...
        self::assertDoesNotMatchRegularExpression(self::STYLING_RULE, (string) preg_replace(self::POINTER, '', implode("\n", $output)));

        // ... and the design-system layer adds only its own statements: no rule of the Tailwind layer comes with it.
        $designSystem = $this->render([...$stack, self::DESIGN_SYSTEM]);
        foreach ($designSystem as $name => $markdown) {
            self::assertStringNotContainsString('<!-- from: ' . self::TAILWIND . ' -->', $markdown, $name);
            foreach (['components.json', 'cn()', '@tailwindcss/vite', 'tailwind.css', '`Ui` primitive', 'class-sorting', 'bg-background'] as $rule) {
                self::assertStringNotContainsString($rule, $markdown, $name . ': ' . $rule);
            }
        }
    }

    /** @param list<string> $stack */
    #[DataProvider('stacks')]
    public function test_a_tailwind_project_gets_no_design_system_rule(array $stack): void {
        $output = $this->render([...$stack, self::TAILWIND]);

        foreach ($output as $name => $markdown) {
            self::assertStringNotContainsString('<!-- from: ' . self::DESIGN_SYSTEM . ' -->', $markdown, $name);
            foreach (['design-system/layers.css', 'tokens.css', 'Storybook', 'stylelint'] as $rule) {
                self::assertStringNotContainsString($rule, $markdown, $name . ': ' . $rule);
            }
        }
        self::assertStringContainsString('<!-- from: ' . self::TAILWIND . ' -->', $output['frontend']);
    }

    public function test_the_rules_that_moved_out_of_the_neutral_layers_arrive_with_the_tailwind_layer(): void {
        $laravel = $this->render(['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', self::TAILWIND]);
        $tailwind = $this->section($laravel['frontend'], 'Tailwind CSS');
        self::assertStringContainsString('configured CSS-first in `resources/css/app.css`', $tailwind);
        self::assertStringContainsString('Use semantic colours (`bg-background`', $tailwind);
        self::assertStringContainsString('Global CSS is limited to tokens, base styles and genuinely global behaviour.', $tailwind);
        $design = $this->section($laravel['frontend'], 'Design system');
        self::assertStringContainsString('with the `Ui` prefix (`Button as UiButton`)', $design);
        self::assertStringContainsString('`cn()` comes from `@/utils/classes`', $design);
        self::assertStringContainsString("\n### Utility classes and tokens\n", $design);
        self::assertStringContainsString("\n### Accessibility ownership\n", $design, 'the neutral accessibility rules stay');
        self::assertStringContainsString('Tailwind CSS 4', $laravel['tools']);

        $lsr = $this->render(['framework/lsr', 'package/inertia-vue', self::TAILWIND]);
        self::assertStringContainsString('`assets/css/tailwind.css`', $this->section($lsr['frontend'], 'Tailwind CSS'));
        self::assertStringContainsString('mapped with `@theme`', $this->section($lsr['frontend'], 'Tailwind CSS'));
        self::assertStringContainsString('components generated into `assets/js/design-system/ui`', $this->section($lsr['frontend'], 'Design system'));
        self::assertStringContainsString('Tailwind class-sorting plugin', $this->section($lsr['frontend'], 'Frontend commands'));

        $astro = $this->render(['framework/astro', self::TAILWIND]);
        $astroTailwind = $this->section($astro['frontend'], 'Tailwind CSS');
        self::assertStringContainsString('plain **`@theme`** block', $astroTailwind);
        self::assertStringContainsString('**No arbitrary values**', $astroTailwind);
        self::assertStringContainsString('component classes in `@layer components`', $astroTailwind);
        self::assertStringContainsString('Tailwind CSS 4', $astro['tools']);
        $astroDesign = $this->section($astro['frontend'], 'Design system');
        foreach (['shadcn-vue', 'with the `Ui` prefix', '`cn()`', '@/utils/classes'] as $vueRule) {
            self::assertStringNotContainsString($vueRule, $astroDesign, 'an Astro project has no shadcn-vue: ' . $vueRule);
        }
        self::assertStringContainsString("\n### Utility classes and tokens\n", $astroDesign, 'the general Tailwind rules stay for Astro');
        self::assertStringContainsString('Prefer `gap` over sibling margins.', $astroDesign);
    }

    public function test_the_design_system_layer_replaces_only_what_still_exists_in_the_layers_it_names(): void {
        $replaced = 0;
        foreach ($this->parts(self::DESIGN_SYSTEM) as $name => $parts) {
            foreach ($parts as $key => $body) {
                foreach ($this->targets($body) as $target) {
                    ++$replaced;
                    self::assertNotSame('', $this->parts($target)[$name][$key] ?? '', sprintf('%s.md › %s replaces %s, which no longer has that part.', $name, $key, $target));
                }
            }
        }
        self::assertGreaterThan(0, $replaced);
    }

    public function test_the_tailwind_section_of_a_filament_project_has_the_styling_layers_text_and_the_panels_once(): void {
        foreach ([self::TAILWIND, self::DESIGN_SYSTEM] as $styling) {
            $section = $this->section($this->render(['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', 'package/filament', $styling])['frontend'], 'Tailwind CSS');

            // The design-system layer has no Tailwind section: the panel's rules are the whole section there.
            self::assertSame($styling === self::TAILWIND ? 1 : 0, substr_count($section, '<!-- from: ' . $styling . ' -->'), $styling);
            self::assertSame(1, substr_count($section, '<!-- from: package/filament -->'), $styling);
            self::assertStringNotContainsString('<!-- from: framework/laravel -->', $section, $styling);
        }

        $alone = $this->section($this->render(['framework/laravel', 'package/filament'])['frontend'], 'Tailwind CSS');
        self::assertStringContainsString('configured CSS-first', $alone, 'a panel without a styling layer still has the theme rules');
        self::assertStringContainsString('no JavaScript Tailwind configuration', $alone);
    }

    public function test_the_react_layer_carries_the_tailwind_rules_the_laravel_layer_no_longer_has(): void {
        $react = $this->section($this->render(['framework/laravel', 'package/laravel-inertia', 'package/laravel-inertia-react'])['frontend'], 'Tailwind CSS');
        $laravel = $this->parts(self::TAILWIND)['frontend']['tailwind css'] ?? null;
        self::assertNotNull($laravel);
        self::assertSame(1, preg_match('/<!-- when: framework\/laravel -->\n(.*?)\n<!-- \/when -->/s', $laravel, $block));

        $rules = array_filter(explode("\n", $block[1]), static fn (string $line): bool => str_starts_with($line, '- '));
        self::assertCount(4, $rules);
        foreach ($rules as $rule) {
            self::assertStringContainsString($rule, $react, 'the React Tailwind rules drifted from the Laravel ones of the Tailwind layer');
        }
    }

    /** @return list<string> layers named by the replace marker at the start of `$body` */
    private function targets(string $body): array {
        if (preg_match(Document::REPLACE_PATTERN, $body, $match) !== 1 || ($match[1] ?? '') === '') {
            return [];
        }

        $targets = preg_split('/\s*,\s*/', $match[1], -1, PREG_SPLIT_NO_EMPTY);

        return $targets === false ? [] : $targets;
    }

    /** @return array<string, array<string, string>> file name => (section key => trimmed text) */
    private function parts(string $layer): array {
        $parts = [];
        foreach (LayerRepository::bundled()->files($layer) as $file) {
            $parts[$file->name] = [];
            foreach (Document::parse($file->body)->sections as $section) {
                $parts[$file->name][$section->key] = trim($section->body);
            }
        }

        return $parts;
    }

    /**
     * @param list<string> $layers
     * @return array<string, string> file name => merged Markdown
     */
    private function render(array $layers): array {
        $repository = LayerRepository::bundled();
        $byName = [];
        foreach (['general', ...$layers] as $layer) {
            foreach ($repository->files($layer) as $file) {
                $byName[$file->name][] = $file;
            }
        }

        return array_map(static fn (array $sources): string => new Merger()->merge($sources, ['general', ...$layers])->markdown, $byName);
    }

    private function section(string $markdown, string $heading): string {
        $start = strpos($markdown, "\n## " . $heading . "\n");
        self::assertNotFalse($start, $heading);
        $end = strpos($markdown, "\n## ", $start + 1);

        return $end === false ? substr($markdown, $start) : substr($markdown, $start, $end - $start);
    }
}
