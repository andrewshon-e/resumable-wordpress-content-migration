<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

final class MigrationReport
{
    /** @var array<string, int> */
    private array $counts;

    public function __construct()
    {
        $this->counts = array_fill_keys(
            array_map(
                static fn (MigrationStatus $status): string => $status->value,
                MigrationStatus::cases()
            ),
            0
        );
    }

    public function record(MigrationStatus $status): void
    {
        ++$this->counts[$status->value];
    }

    public function count(MigrationStatus $status): int
    {
        return $this->counts[$status->value];
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return $this->counts;
    }

    public function hasFailed(): bool
    {
        return $this->count(MigrationStatus::Failed) > 0;
    }
}
