<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests\Support;

use Portfolio\ContentMigration\Contract\CheckpointStore;

final class InMemoryCheckpointStore implements CheckpointStore
{
    /** @var array<string, int> */
    private array $lines = [];

    public function lastProcessedLine(string $migrationId): int
    {
        return $this->lines[$migrationId] ?? 0;
    }

    public function save(string $migrationId, int $line): void
    {
        $this->lines[$migrationId] = $line;
    }
}
