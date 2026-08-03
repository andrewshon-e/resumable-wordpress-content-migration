<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Contract;

use Portfolio\ContentMigration\Domain\MigrationEvent;

interface MigrationObserver
{
    public function onEvent(MigrationEvent $event): void;
}
