<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests\Support;

use Portfolio\ContentMigration\Contract\MigrationObserver;
use Portfolio\ContentMigration\Domain\MigrationEvent;

final class RecordingObserver implements MigrationObserver
{
    /** @var list<MigrationEvent> */
    public array $events = [];

    public function onEvent(MigrationEvent $event): void
    {
        $this->events[] = $event;
    }
}
