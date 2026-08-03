<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Contract;

interface CheckpointStore
{
    public function lastProcessedLine(string $migrationId): int;

    public function save(string $migrationId, int $line): void;
}
