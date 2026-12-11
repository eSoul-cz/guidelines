<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Tests;

use Esoul\Guidelines\Layer\LayerRepository;
use Esoul\Guidelines\Merge\Merger;
use PHPUnit\Framework\TestCase;

/** The bundled `package/i18n` layer merged after the Laravel, Inertia and Vue layers it adds to. */
final class I18nLayerTest extends TestCase
{
    public function test_the_layer_follows_the_package_layers_it_adds_to_in_the_catalog(): void {
        $layers = LayerRepository::bundled()->layers();

        self::assertContains('package/i18n', $layers);
        foreach (['package/inertia-vue', 'package/laravel-inertia', 'package/mariadb', 'package/test-evidence'] as $other) {
            self::assertLessThan(array_search('package/i18n', $layers, true), array_search($other, $layers, true), $other);
        }
    }

    public function test_the_layer_adds_its_sections_to_the_four_topics_and_the_directory_tree_to_the_vue_structure(): void {
        $output = $this->render(['framework/laravel', 'package/inertia-vue', 'package/laravel-inertia', 'package/i18n']);

        foreach (['architecture', 'frontend', 'testing', 'tools'] as $name) {
            self::assertSame(1, substr_count($output[$name], "\n## Internationalisation\n"), $name);
        }

        $structure = $this->section($output['frontend'], 'Project structure and locality');
        self::assertStringContainsString('<!-- from: package/i18n -->', $structure);
        self::assertStringContainsString('├── pages/', $structure, 'the Vue tree stays');
        self::assertStringContainsString('<js-root>/i18n/', $structure);
        self::assertLessThan(strpos($structure, '<js-root>/i18n/'), strpos($structure, '├── pages/'));
        self::assertSame(1, substr_count($output['frontend'], "\n## Project structure and locality\n"));
    }

    public function test_the_layer_names_no_locale_of_its_own(): void {
        foreach ($this->render(['framework/laravel', 'package/i18n']) as $name => $markdown) {
            if ( ! str_contains($markdown, 'Internationalisation')) {
                continue;
            }
            self::assertDoesNotMatchRegularExpression('/\b(?:cs_CZ|en_US|en_GB|cs-CZ|Czech)\b/', $this->section($markdown, 'Internationalisation'), $name);
        }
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
