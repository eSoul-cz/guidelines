<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Tests;

use Esoul\Guidelines\Config\ProjectConfig;
use PHPUnit\Framework\Attributes\DataProvider;

/** The two styling layers, `package/design-system` and `package/tailwind-shadcn`: what selects them and that a project has at most one. */
final class StylingLayersTest extends TestCase
{
    protected function setUp(): void {
        parent::setUp();
        $this->seedLayers();
        foreach (['package/inertia-vue', 'package/design-system', 'package/tailwind-shadcn', 'package/laravel-inertia', 'package/laravel-inertia-react'] as $layer) {
            $this->layer($layer, 'frontend.md', "# Project guidelines - Frontend\n");
        }
        file_put_contents($this->project . '/composer.json', '{"require":{"laravel/framework":"^13.0"}}');
    }

    public function test_the_kit_dependency_selects_the_design_system_layer(): void {
        file_put_contents($this->project . '/package.json', '{"dependencies":{"@inertiajs/vue3":"^3.0","@esoul-cz/ui":"~0.1"}}');

        $this->run_('init');

        self::assertSame(['general', 'framework/laravel', 'package/design-system', 'package/inertia-vue'], $this->layersOfConfig());
    }

    public function test_the_shadcn_configuration_file_selects_the_tailwind_layer(): void {
        file_put_contents($this->project . '/package.json', '{"dependencies":{"@inertiajs/vue3":"^3.0"}}');
        file_put_contents($this->project . '/components.json', '{}');

        $this->run_('init');

        self::assertSame(['general', 'framework/laravel', 'package/inertia-vue', 'package/tailwind-shadcn'], $this->layersOfConfig());
    }

    public function test_a_shadcn_configuration_file_left_over_beside_the_kit_does_not_select_the_tailwind_layer(): void {
        file_put_contents($this->project . '/package.json', '{"dependencies":{"@inertiajs/vue3":"^3.0","@esoul-cz/ui":"~0.1"}}');
        file_put_contents($this->project . '/components.json', '{}');

        $this->run_('init');

        self::assertSame(['general', 'framework/laravel', 'package/design-system', 'package/inertia-vue'], $this->layersOfConfig());
    }

    public function test_neither_styling_layer_is_selected_without_its_marker(): void {
        file_put_contents($this->project . '/package.json', '{"dependencies":{"@inertiajs/vue3":"^3.0","tailwindcss":"^4.0"}}');

        $this->run_('init');

        self::assertSame(['general', 'framework/laravel', 'package/inertia-vue'], $this->layersOfConfig());
    }

    public function test_a_react_project_keeps_its_own_styling_whatever_the_shadcn_file_and_the_kit_say(): void {
        file_put_contents($this->project . '/composer.json', '{"require":{"laravel/framework":"^13.0","inertiajs/inertia-laravel":"^3.0"}}');
        file_put_contents($this->project . '/package.json', '{"dependencies":{"@inertiajs/react":"^3.0","@esoul-cz/ui":"~0.1"}}');
        file_put_contents($this->project . '/components.json', '{}');

        $this->run_('init');

        self::assertSame(['general', 'framework/laravel', 'package/laravel-inertia', 'package/laravel-inertia-react'], $this->layersOfConfig());
    }

    #[DataProvider('conflictingLayers')]
    public function test_a_config_with_two_styling_layers_is_refused(string $first, string $second): void {
        $this->config(json_encode(['layers' => ['general', 'framework/laravel', $first, $second]], JSON_THROW_ON_ERROR));

        $this->assertFailsWith(sprintf('"%s" and "%s", which exclude each other', $first, $second), fn () => ProjectConfig::load($this->project));
    }

    /** @return iterable<string, array{string, string}> */
    public static function conflictingLayers(): iterable {
        yield 'the kit and Tailwind' => ['package/design-system', 'package/tailwind-shadcn'];
        yield 'the kit and React' => ['package/design-system', 'package/laravel-inertia-react'];
        yield 'Tailwind and React' => ['package/tailwind-shadcn', 'package/laravel-inertia-react'];
    }

    public function test_one_styling_layer_beside_the_other_layers_is_accepted(): void {
        $this->config(json_encode(['layers' => ['general', 'framework/laravel', 'package/inertia-vue', 'package/tailwind-shadcn']], JSON_THROW_ON_ERROR));

        self::assertSame(['general', 'framework/laravel', 'package/inertia-vue', 'package/tailwind-shadcn'], ProjectConfig::load($this->project)->layers);
    }

    /** @return list<string> */
    private function layersOfConfig(): array {
        /** @var array{layers: list<string>} $config */
        $config = json_decode($this->read('esoul-guidelines.json'), true);

        return $config['layers'];
    }
}
