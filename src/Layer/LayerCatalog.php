<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Layer;

use Esoul\Guidelines\GuidelinesException;
use Esoul\Guidelines\Source\CopyTree;

/**
 * Every layer a project can select: the bundled layers and the layers of its guideline sources, read from the
 * committed copy `.esoul/guidelines/<source>/` (or from the directory given for a source, e.g. a fresh checkout).
 */
final class LayerCatalog
{
    /** Where a project keeps the copy of its guideline sources, relative to the project root. */
    public const string COPY_DIR = '.esoul/guidelines';

    /** @var array<string, LayerRepository> */
    private array $sources = [];

    /**
     * @param array<int|string, string> $sourceDirs source name => directory with the layers, instead of the committed copy
     */
    public function __construct(
        private readonly LayerRepository $bundled,
        private readonly string $root,
        private readonly array $sourceDirs = [],
    ) {
    }

    public static function copyDir(string $root, string $source): string {
        return $root . '/' . self::COPY_DIR . '/' . $source;
    }

    /** @return list<string> the bundled layers */
    public function layers(): array {
        return $this->bundled->layers();
    }

    /** @return list<string> the prefixed layers of one source; empty when the project has no copy of it */
    public function sourceLayers(string $source): array {
        return $this->repository($source)?->layers() ?? [];
    }

    public function hasCopy(string $source): bool {
        return is_dir($this->dir($source));
    }

    public function has(string $id): bool {
        $source = LayerId::source($id);

        return $source === null ? $this->bundled->has($id) : ($this->repository($source)?->has($id) ?? false);
    }

    /**
     * Whether a conditional block may name the layer. A committed copy holds only the selected layers of its
     * source, so there a layer of that source the project did not select cannot be told from a missing one: it
     * counts as known, because `sync` already checked every name against the full checkout. A name of a source with
     * no copy, and a bundled name, is known only when the layer exists.
     */
    public function knows(string $id): bool {
        if ($this->has($id)) {
            return true;
        }
        $source = LayerId::source($id);

        return $source !== null && ! isset($this->sourceDirs[$source]) && LayerId::isValidSource($source) && $this->hasCopy($source);
    }

    /**
     * @return list<SourceFile>
     */
    public function files(string $id): array {
        $source = LayerId::source($id);
        if ($source === null) {
            return $this->bundled->files($id);
        }

        $repository = $this->repository($source);
        if ($repository === null) {
            throw new GuidelinesException(sprintf('Cannot read layer "%s": the project has no copy of the source "%s" in %s/%s/. Run `esoul-guidelines sync`.', $id, $source, self::COPY_DIR, $source));
        }

        return $repository->files($id);
    }

    private function dir(string $source): string {
        return $this->sourceDirs[$source] ?? self::copyDir($this->root, $source);
    }

    private function repository(string $source): ?LayerRepository {
        if ( ! LayerId::isValidSource($source) || ! is_dir($this->dir($source))) {
            return null;
        }
        if ( ! isset($this->sourceDirs[$source]) && ! CopyTree::isPlain($this->root, self::COPY_DIR . '/' . $source, true)) {
            throw new GuidelinesException(sprintf('%s/%s/ is a symlink or lies behind one; the copy of a guideline source is never read through symlinks.', self::COPY_DIR, $source));
        }

        return $this->sources[$source] ??= new LayerRepository($this->dir($source), $source);
    }
}
