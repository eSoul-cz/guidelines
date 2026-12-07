<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Tests;

use Esoul\Guidelines\Layer\LayerRepository;
use Esoul\Guidelines\Merge\Merger;
use PHPUnit\Framework\TestCase;

/** The bundled `package/design-system` layer merged after the layers whose sections it replaces. */
final class DesignSystemLayerTest extends TestCase
{
    public function test_the_layer_follows_the_package_layers_it_replaces_sections_of_in_the_catalog(): void {
        $layers = LayerRepository::bundled()->layers();

        self::assertContains('package/design-system', $layers);
        foreach (['package/inertia-vue', 'package/laravel-inertia', 'package/filament', 'package/i18n'] as $other) {
            self::assertLessThan(array_search('package/design-system', $layers, true), array_search($other, $layers, true), $other);
        }
    }

    public function test_the_layer_has_its_three_topics_with_one_section_each(): void {
        $output = $this->render(['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', 'package/design-system']);

        foreach (['Design system', 'Design tokens', 'CSS architecture', 'Pages from components', 'Browser support', 'Design to component map', 'Design-system exceptions'] as $heading) {
            self::assertSame(1, substr_count($output['frontend'], "\n## " . $heading . "\n"), $heading);
        }
        self::assertSame(1, substr_count($output['testing'], "\n## Design-system tests\n"));
        self::assertSame(1, substr_count($output['tools'], "\n## Design system\n"));
    }

    public function test_the_design_system_section_replaces_the_neutral_text_of_the_vue_and_lsr_layers_and_none_of_the_tailwind_rules_come_along(): void {
        foreach ([['framework/laravel', 'package/inertia-vue'], ['framework/lsr', 'package/inertia-vue']] as $stack) {
            $section = $this->section($this->render([...$stack, 'package/design-system'])['frontend'], 'Design system');

            self::assertStringContainsString('<!-- from: package/design-system -->', $section);
            self::assertStringNotContainsString('<!-- from: package/inertia-vue -->', $section);
            self::assertStringNotContainsString('<!-- from: framework/lsr -->', $section);
            self::assertStringNotContainsString('shadcn-vue', $section);
            self::assertStringNotContainsString('components.json', $section);
            self::assertStringNotContainsString('### Utility classes and tokens', $section);
        }
    }

    public function test_the_layer_has_no_tailwind_section_so_a_filament_project_gets_the_panels_alone_and_the_exceptions_name_the_panel(): void {
        $laravel = $this->render(['framework/laravel', 'package/filament', 'package/design-system'])['frontend'];
        $tailwind = $this->section($laravel, 'Tailwind CSS');
        self::assertStringNotContainsString('<!-- from: package/design-system -->', $tailwind);
        self::assertStringNotContainsString('<!-- from: framework/laravel -->', $tailwind);
        self::assertStringContainsString('<!-- from: package/filament -->', $tailwind);
        self::assertStringContainsString('A Filament admin panel keeps Tailwind CSS', $this->section($laravel, 'Design-system exceptions'));
        self::assertStringContainsString('the application\'s global CSS entry is the design system\'s', $this->section($laravel, 'Design-system exceptions'));

        $lsr = $this->render(['framework/lsr', 'package/inertia-vue', 'package/design-system'])['frontend'];
        self::assertStringNotContainsString("\n## Tailwind CSS\n", $lsr);
        self::assertStringNotContainsString('@tailwindcss/vite', $lsr);
    }

    public function test_the_astro_sections_that_name_tailwind_are_replaced_and_the_rest_of_the_layer_stays(): void {
        $frontend = $this->render(['framework/astro', 'package/design-system'])['frontend'];

        $tokens = $this->section($frontend, 'Design tokens');
        self::assertStringNotContainsString('**`@theme`**', $tokens);
        self::assertStringNotContainsString('<!-- from: framework/astro -->', $tokens);
        self::assertStringContainsString('tokens.css', $tokens);

        $map = $this->section($frontend, 'Design to component map');
        self::assertStringNotContainsString('returns 404 in production', $map);
        self::assertStringContainsString('docs/design-system/', $map);

        self::assertStringNotContainsString("not from Tailwind's defaults", $frontend);
        self::assertStringContainsString("\n## Scoped styles\n", $frontend, 'the Astro rules that still hold stay');
        self::assertStringContainsString("\n## Fonts\n", $frontend);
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
