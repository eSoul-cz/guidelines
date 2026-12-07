<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Detect;

/** Detects guideline layers from `composer.json` and `package.json` dependencies, and from files of the styling addons: the design-system foundation (`contract.css`) and `components.json` of shadcn-vue. */
final class StackDetector
{
    /** @var array<string, string> composer package => layer */
    private const array COMPOSER = [
        'laravel/framework' => 'framework/laravel',
        'lsr/core' => 'framework/lsr',
        'lsr/cqrs' => 'package/lsr-cqrs',
        'filament/filament' => 'package/filament',
        'lunarphp/lunar' => 'package/lunar',
        'infection/infection' => 'package/mutation-testing',
        'esoul-cz/phpunit-test-evidence' => 'package/test-evidence',
    ];

    /** @var array<string, list<string>> layer => composer packages that must all be required */
    private const array COMPOSER_COMBINED = [
        'package/laravel-inertia' => ['laravel/framework', 'inertiajs/inertia-laravel'],
    ];

    /** The configuration file of shadcn-vue, which the `package/tailwind-shadcn` layer is detected from. */
    private const string SHADCN_CONFIG = 'components.json';

    /** The files of the `design-system` template addon's foundation, one per framework's CSS root, which the `package/design-system` layer is detected from. */
    private const array DESIGN_SYSTEM_MARKERS = [
        'resources/css/design-system/contract.css',
        'assets/css/design-system/contract.css',
        'src/styles/design-system/contract.css',
    ];

    /** @var array<string, string> npm package => layer */
    private const array NPM = [
        'astro' => 'framework/astro',
        '@inertiajs/vue3' => 'package/inertia-vue',
    ];

    /** @var array<string, array{0: string, 1: string}> layer => [detected layer, npm package] that must both be present (a client variant of a server layer) */
    private const array LAYER_WITH_NPM = [
        'package/laravel-inertia-react' => ['package/laravel-inertia', '@inertiajs/react'],
    ];

    /** @var array<string, string> layer => layer it brings along (Lunar's admin is a Filament panel, though the project never requires Filament directly) */
    private const array IMPLIES = [
        'package/lunar' => 'package/filament',
    ];

    /** @var array<string, string> `DB_CONNECTION` driver (Laravel) => engine layer; sqlite and the other drivers select none */
    private const array DB_ENGINE = [
        'mariadb' => 'package/mariadb',
        'mysql' => 'package/mariadb',
        'pgsql' => 'package/postgres',
    ];

    /**
     * @return list<string> detected layers (without `general`), frameworks first
     */
    public function detect(string $root): array {
        $found = [];
        $composer = $this->dependencies($root . '/composer.json', ['require', 'require-dev']);
        foreach ($composer as $package) {
            if (isset(self::COMPOSER[$package])) {
                $found[self::COMPOSER[$package]] = true;
            }
        }
        foreach (self::COMPOSER_COMBINED as $layer => $packages) {
            if (array_diff($packages, $composer) === []) {
                $found[$layer] = true;
            }
        }
        $npm = $this->dependencies($root . '/package.json', ['dependencies', 'devDependencies']);
        foreach ($npm as $package) {
            if (isset(self::NPM[$package])) {
                $found[self::NPM[$package]] = true;
            }
        }
        foreach (self::LAYER_WITH_NPM as $layer => [$required, $package]) {
            if (isset($found[$required]) && in_array($package, $npm, true)) {
                $found[$layer] = true;
            }
        }
        // The two styling layers exclude each other and the React layer carries its own Tailwind and shadcn/ui rules: the design-system foundation file
        // decides for `package/design-system`, the shadcn configuration file for `package/tailwind-shadcn` only when neither of the others applies.
        if ($this->hasDesignSystem($root)) {
            $found['package/design-system'] = true;
        }
        if (isset($found['package/laravel-inertia-react'])) {
            unset($found['package/design-system']);
        } elseif ( ! isset($found['package/design-system']) && is_file($root . '/' . self::SHADCN_CONFIG)) {
            $found['package/tailwind-shadcn'] = true;
        }
        if (isset($found['framework/laravel']) && ($engine = $this->databaseLayer($root . '/.env.example')) !== null) {
            $found[$engine] = true;
        }

        foreach (self::IMPLIES as $layer => $implied) {
            if (isset($found[$layer])) {
                $found[$implied] = true;
            }
        }

        $layers = array_keys($found);
        usort($layers, static fn (string $a, string $b): int => [str_starts_with($a, 'framework/') ? 0 : 1, $a] <=> [str_starts_with($b, 'framework/') ? 0 : 1, $b]);

        return $layers;
    }

    /** Whether the project has the foundation of the `design-system` addon: its `contract.css` in the CSS root of the stack. */
    private function hasDesignSystem(string $root): bool {
        foreach (self::DESIGN_SYSTEM_MARKERS as $marker) {
            if (is_file($root . '/' . $marker)) {
                return true;
            }
        }

        return false;
    }

    /** The database engine layer for the `DB_CONNECTION` of `.env.example`; null for sqlite, another driver or no setting. */
    private function databaseLayer(string $file): ?string {
        $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : false;
        if ($lines === false) {
            return null;
        }

        $driver = '';
        foreach ($lines as $line) {
            if (preg_match('/^\s*(?:export\s+)?DB_CONNECTION\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s#]*))/', $line, $match) === 1) {
                $driver = strtolower(implode('', array_slice($match, 1)));
            }
        }

        return self::DB_ENGINE[$driver] ?? null;
    }

    /**
     * @param list<string> $sections
     * @return list<string>
     */
    private function dependencies(string $file, array $sections): array {
        if ( ! is_file($file)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($file), true);
        if ( ! is_array($data)) {
            return [];
        }

        $names = [];
        foreach ($sections as $section) {
            if (is_array($data[$section] ?? null)) {
                array_push($names, ...array_map('strval', array_keys($data[$section])));
            }
        }

        return $names;
    }
}
