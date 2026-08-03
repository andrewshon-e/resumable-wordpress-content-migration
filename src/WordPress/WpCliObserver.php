<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\WordPress;

use Portfolio\ContentMigration\Contract\MigrationObserver;
use Portfolio\ContentMigration\Domain\MigrationEvent;
use Portfolio\ContentMigration\Domain\MigrationStatus;
use WP_CLI;

final class WpCliObserver implements MigrationObserver
{
    public function onEvent(MigrationEvent $event): void
    {
        $context = sprintf(
            'line=%d source_id=%s',
            $event->line,
            $event->sourceId ?? 'unknown'
        );
        $message = sprintf('[%s] %s', $context, $event->message);

        match ($event->status) {
            MigrationStatus::Invalid => WP_CLI::warning($message),
            MigrationStatus::Failed => WP_CLI::error($message, false),
            default => WP_CLI::log($message),
        };
    }
}
