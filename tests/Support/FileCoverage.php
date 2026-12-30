<?php

declare(strict_types=1);

namespace Tests\Support;

final class FileCoverage
{
    /**
     * @param  int[]  $missingLines  Line numbers of statements that never ran.
     */
    public function __construct(
        public readonly string $name,
        public readonly int $covered,
        public readonly int $total,
        public readonly array $missingLines
    ) {}

    public function percent(): float
    {
        return ($this->covered / $this->total) * 100;
    }

    public function isFullyCovered(): bool
    {
        return $this->covered === $this->total;
    }
}
