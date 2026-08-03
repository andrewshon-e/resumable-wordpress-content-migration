<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

use InvalidArgumentException;

final readonly class MigrationOptions
{
    public function __construct(
        public string $migrationId,
        public bool $dryRun = false,
    ) {
        if ($migrationId === '' || preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/', $migrationId) !== 1) {
            throw new InvalidArgumentException('migrationId contains unsupported characters.');
        }
    }
}
