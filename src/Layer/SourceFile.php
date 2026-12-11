<?php

declare(strict_types=1);

namespace Esoul\Guidelines\Layer;

/** One guideline source file of a layer. */
final readonly class SourceFile
{
    /**
     * @param array<string, mixed> $frontmatter
     */
    public function __construct(
        public string $layer,
        /** Output name without `.md`, e.g. `testing`. */
        public string $name,
        /** Path relative to the guidelines resources dir, e.g. `general/testing.md`. */
        public string $relativePath,
        public array $frontmatter,
        public string $body,
        public string $hash,
        /** Lines of the file before `$body` (the frontmatter), so that a line in the body is a line of the file. */
        public int $lineOffset = 0,
    ) {
    }

    /** The same file with another body; the hash stays the one of the source on disk. */
    public function withBody(string $body): self {
        return new self($this->layer, $this->name, $this->relativePath, $this->frontmatter, $body, $this->hash, $this->lineOffset);
    }
}
