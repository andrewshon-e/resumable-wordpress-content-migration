<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

final readonly class MigrationEvent
{
    public function __construct(
        public MigrationStatus $status,
        public int $line,
        public ?string $sourceId,
        public string $message,
    ) {
    }
}
