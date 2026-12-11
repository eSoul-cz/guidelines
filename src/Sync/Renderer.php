<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Sync;

use Esoul\Guidelines\Config\ProjectConfig;
use Esoul\Guidelines\Layer\LayerCatalog;
use Esoul\Guidelines\Layer\SourceFile;
use Esoul\Guidelines\Markdown\Anchors;
use Esoul\Guidelines\Markdown\ConditionalBlocks;
use Esoul\Guidelines\Merge\MergedGuideline;
use Esoul\Guidelines\Merge\Merger;

/** Renders the selected layers into the list of managed-block targets. */
final class Renderer
{
    public const string OUTPUT_DIR = 'docs/project_guidelines';

    public const string AGENTS_FILE = 'AGENTS.md';

    private const string LOCAL_NOTE = '> Local additions go below this managed block. Content outside the block is preserved when the guidelines are synced.';

    /** The output directory is two levels below the project root, where the ADR paths of the exceptions start. */
    private const string ADR_LINK_PREFIX = '../../';

    public function __construct(
        private readonly LayerCatalog $layers,
        private readonly Merger $merger = new Merger(),
    ) {
    }

    /**
     * @return list<Target> guideline files (ordered), then the index, then the AGENTS.md block
     */
    public function render(ProjectConfig $config): array {
        $byName = [];
        foreach ($config->layers as $layer) {
            foreach ($this->layers->files($layer) as $file) {
                if ( ! in_array($file->name, $config->exclude, true)) {
                    // Validates the blocks against the file as written: the exception markers added below shift its lines.
                    ConditionalBlocks::resolve($file->body, $config->layers, $this->layers->knows(...), $file->relativePath, $file->lineOffset);
                    $byName[$file->name][] = $this->withExceptionMarkers($file, $config);
                }
            }
        }

        $guidelines = [];
        foreach ($byName as $sources) {
            /** @var list<SourceFile> $sources */
            $guidelines[] = $this->merger->merge($sources, $config->layers, $this->layers->knows(...));
        }
        usort($guidelines, static fn (MergedGuideline $a, MergedGuideline $b): int => [$a->order, $a->name] <=> [$b->order, $b->name]);

        $targets = [];
        foreach ($guidelines as $guideline) {
            $targets[] = new Target(
                Target::KIND_GUIDELINE,
                self::OUTPUT_DIR . '/' . $guideline->name . '.md',
                $guideline->name,
                $guideline->markdown . "\n\n" . self::LOCAL_NOTE,
                $guideline->sources,
            );
        }
        $targets[] = new Target(
            Target::KIND_INDEX,
            self::OUTPUT_DIR . '/index.md',
            'index',
            $this->renderIndex($config, $guidelines),
        );
        $targets[] = new Target(
            Target::KIND_AGENTS,
            self::AGENTS_FILE,
            'agents',
            $this->renderAgents($guidelines),
        );

        return $targets;
    }

    /** Adds the "Project exception" paragraph under every overridden heading of this source file. */
    private function withExceptionMarkers(SourceFile $file, ProjectConfig $config): SourceFile {
        $body = $file->body;
        foreach ($config->exceptions as $exception) {
            if ($exception->file !== $file->relativePath || $exception->isProtected()) {
                continue;
            }
            $body = Anchors::insertUnder($body, $exception->anchor, $exception->marker(self::ADR_LINK_PREFIX)) ?? $body;
        }

        return $body === $file->body ? $file : $file->withBody($body);
    }

    /**
     * @param list<MergedGuideline> $guidelines
     */
    private function renderIndex(ProjectConfig $config, array $guidelines): string {
        $lines = [
            '# Project guidelines - Index',
            '',
            'Read the guidelines that cover the code you are about to change. These rules take precedence over generic framework documentation and generated advice.',
            '',
            'Layers: ' . implode(', ', array_map(static fn (string $l): string => '`' . $l . '`', $config->layers)) . '.',
            '',
            ...($config->exceptions === [] ? [] : [
                'A rule marked **Project exception** is overridden for this project by the ADR it links; the text under the marker applies instead.',
                '',
            ]),
            '| Guideline | Covers | Layers |',
            '|---|---|---|',
        ];
        foreach ($guidelines as $guideline) {
            $lines[] = sprintf(
                '| [%s](%s.md) | %s | %s |',
                $guideline->title,
                $guideline->name,
                str_replace('|', '\\|', $guideline->summary),
                implode(', ', array_map(static fn (string $l): string => '`' . $l . '`', $guideline->layers)),
            );
        }
        $lines[] = '';
        $lines[] = self::LOCAL_NOTE;

        return implode("\n", $lines);
    }

    /**
     * @param list<MergedGuideline> $guidelines
     */
    private function renderAgents(array $guidelines): string {
        $lines = [
            '## Project guidelines',
            '',
            'Before changing code, read [docs/project_guidelines/index.md](' . self::OUTPUT_DIR . '/index.md) and the guidelines that cover what you touch. '
            . 'They take precedence over generic framework documentation and generated advice. '
            . 'This block is managed by `esoul-guidelines`; do not edit it, run `esoul-guidelines sync` (`vendor/bin/esoul-guidelines sync` where the package is a Composer dependency of the project) instead.',
        ];

        $always = array_filter($guidelines, static fn (MergedGuideline $g): bool => $g->agents);
        if ($always !== []) {
            $lines[] = '';
            $lines[] = 'Rules for every task:';
            $lines[] = '';
            foreach ($always as $guideline) {
                $lines[] = sprintf(
                    '- [%s](%s/%s.md)%s',
                    $guideline->title,
                    self::OUTPUT_DIR,
                    $guideline->name,
                    $guideline->summary !== '' ? ' - ' . $guideline->summary : '',
                );
            }
        }

        return implode("\n", $lines);
    }
}
