<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration;

use InvalidArgumentException;
use Portfolio\ContentMigration\Contract\ArticleRepository;
use Portfolio\ContentMigration\Contract\CheckpointStore;
use Portfolio\ContentMigration\Contract\MigrationObserver;
use Portfolio\ContentMigration\Domain\LegacyArticle;
use Portfolio\ContentMigration\Domain\MigrationEvent;
use Portfolio\ContentMigration\Domain\MigrationOptions;
use Portfolio\ContentMigration\Domain\MigrationReport;
use Portfolio\ContentMigration\Domain\MigrationStatus;
use Portfolio\ContentMigration\Domain\SourceItem;
use Throwable;

final readonly class MigrationRunner
{
    public function __construct(
        private ArticleRepository $repository,
        private CheckpointStore $checkpoints,
        private MigrationObserver $observer,
    ) {
    }

    /**
     * Invalid input is reported and skipped. Persistence failures stop the run without
     * advancing the checkpoint, so the failed record is retried on the next invocation.
     *
     * @param iterable<SourceItem> $items
     */
    public function run(iterable $items, MigrationOptions $options): MigrationReport
    {
        $report = new MigrationReport();
        $lastProcessedLine = $this->checkpoints->lastProcessedLine($options->migrationId);

        foreach ($items as $item) {
            if ($item->line <= $lastProcessedLine) {
                continue;
            }

            if (! $item->isValid()) {
                $this->record(
                    $report,
                    new MigrationEvent(MigrationStatus::Invalid, $item->line, null, $item->error())
                );
                $this->checkpoints->save($options->migrationId, $item->line);
                continue;
            }

            try {
                $article = LegacyArticle::fromArray($item->payload());
            } catch (InvalidArgumentException $exception) {
                $this->record(
                    $report,
                    new MigrationEvent(MigrationStatus::Invalid, $item->line, null, $exception->getMessage())
                );
                $this->checkpoints->save($options->migrationId, $item->line);
                continue;
            }

            try {
                $event = $this->migrate($article, $item->line, $options->dryRun);
            } catch (Throwable $exception) {
                $this->record(
                    $report,
                    new MigrationEvent(
                        MigrationStatus::Failed,
                        $item->line,
                        $article->sourceId,
                        $exception->getMessage()
                    )
                );
                break;
            }

            $this->record($report, $event);

            if (! $options->dryRun) {
                $this->checkpoints->save($options->migrationId, $item->line);
            }
        }

        return $report;
    }

    private function migrate(LegacyArticle $article, int $line, bool $dryRun): MigrationEvent
    {
        $fingerprint = $article->fingerprint();
        $stored = $this->repository->findBySourceId($article->sourceId);

        if ($stored === null) {
            if ($dryRun) {
                return new MigrationEvent(
                    MigrationStatus::WouldCreate,
                    $line,
                    $article->sourceId,
                    'Article would be created.'
                );
            }

            $postId = $this->repository->insert($article, $fingerprint);

            return new MigrationEvent(
                MigrationStatus::Created,
                $line,
                $article->sourceId,
                sprintf('Created post %d.', $postId)
            );
        }

        if (hash_equals($stored->fingerprint, $fingerprint)) {
            return new MigrationEvent(
                MigrationStatus::Skipped,
                $line,
                $article->sourceId,
                sprintf('Post %d is unchanged.', $stored->postId)
            );
        }

        if ($dryRun) {
            return new MigrationEvent(
                MigrationStatus::WouldUpdate,
                $line,
                $article->sourceId,
                sprintf('Post %d would be updated.', $stored->postId)
            );
        }

        $this->repository->update($stored->postId, $article, $fingerprint);

        return new MigrationEvent(
            MigrationStatus::Updated,
            $line,
            $article->sourceId,
            sprintf('Updated post %d.', $stored->postId)
        );
    }

    private function record(MigrationReport $report, MigrationEvent $event): void
    {
        $report->record($event->status);
        $this->observer->onEvent($event);
    }
}
