<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests;

use PHPUnit\Framework\TestCase;
use Portfolio\ContentMigration\Domain\LegacyArticle;
use Portfolio\ContentMigration\Domain\MigrationOptions;
use Portfolio\ContentMigration\Domain\MigrationStatus;
use Portfolio\ContentMigration\Domain\SourceItem;
use Portfolio\ContentMigration\MigrationRunner;
use Portfolio\ContentMigration\Tests\Support\InMemoryArticleRepository;
use Portfolio\ContentMigration\Tests\Support\InMemoryCheckpointStore;
use Portfolio\ContentMigration\Tests\Support\RecordingObserver;

final class MigrationRunnerTest extends TestCase
{
    private InMemoryArticleRepository $repository;

    private InMemoryCheckpointStore $checkpoints;

    private RecordingObserver $observer;

    private MigrationRunner $runner;

    protected function setUp(): void
    {
        $this->repository = new InMemoryArticleRepository();
        $this->checkpoints = new InMemoryCheckpointStore();
        $this->observer = new RecordingObserver();
        $this->runner = new MigrationRunner($this->repository, $this->checkpoints, $this->observer);
    }

    public function testCreatesUpdatesAndSkipsArticlesIdempotently(): void
    {
        $unchanged = LegacyArticle::fromArray($this->payload('unchanged', 'Same title'));
        $changed = LegacyArticle::fromArray($this->payload('changed', 'Old title'));
        $this->repository->seed($unchanged);
        $this->repository->seed($changed);
        $this->repository->insertCalls = 0;

        $report = $this->runner->run(
            [
                SourceItem::valid(1, $this->payload('new', 'New article')),
                SourceItem::valid(2, $this->payload('unchanged', 'Same title')),
                SourceItem::valid(3, $this->payload('changed', 'Revised title')),
            ],
            new MigrationOptions('daily-import')
        );

        self::assertSame(1, $report->count(MigrationStatus::Created));
        self::assertSame(1, $report->count(MigrationStatus::Skipped));
        self::assertSame(1, $report->count(MigrationStatus::Updated));
        self::assertSame(1, $this->repository->insertCalls);
        self::assertSame(1, $this->repository->updateCalls);
        self::assertSame('Revised title', $this->repository->article('changed')?->title);
        self::assertSame(3, $this->checkpoints->lastProcessedLine('daily-import'));
    }

    public function testInvalidInputIsReportedAndDoesNotBlockLaterRecords(): void
    {
        $report = $this->runner->run(
            [
                SourceItem::invalid(1, 'Malformed JSON.'),
                SourceItem::valid(2, $this->payload('bad-status', 'Bad', ['status' => 'deleted'])),
                SourceItem::valid(3, $this->payload('valid', 'Valid article')),
            ],
            new MigrationOptions('validation-import')
        );

        self::assertSame(2, $report->count(MigrationStatus::Invalid));
        self::assertSame(1, $report->count(MigrationStatus::Created));
        self::assertSame(3, $this->checkpoints->lastProcessedLine('validation-import'));
    }

    public function testDryRunDoesNotWriteOrAdvanceTheCheckpoint(): void
    {
        $existing = LegacyArticle::fromArray($this->payload('existing', 'Old title'));
        $this->repository->seed($existing);
        $this->repository->insertCalls = 0;

        $report = $this->runner->run(
            [
                SourceItem::valid(1, $this->payload('new', 'New article')),
                SourceItem::valid(2, $this->payload('existing', 'New title')),
            ],
            new MigrationOptions('dry-run-import', true)
        );

        self::assertSame(1, $report->count(MigrationStatus::WouldCreate));
        self::assertSame(1, $report->count(MigrationStatus::WouldUpdate));
        self::assertSame(0, $this->repository->insertCalls);
        self::assertSame(0, $this->repository->updateCalls);
        self::assertSame(0, $this->checkpoints->lastProcessedLine('dry-run-import'));
    }

    public function testPersistenceFailureStopsBeforeAdvancingPastTheFailedRecord(): void
    {
        $this->repository->failOnSourceId = 'database-error';

        $report = $this->runner->run(
            [
                SourceItem::valid(1, $this->payload('first', 'First')),
                SourceItem::valid(2, $this->payload('database-error', 'Second')),
                SourceItem::valid(3, $this->payload('never-reached', 'Third')),
            ],
            new MigrationOptions('resumable-import')
        );

        self::assertSame(1, $report->count(MigrationStatus::Created));
        self::assertSame(1, $report->count(MigrationStatus::Failed));
        self::assertNull($this->repository->article('never-reached'));
        self::assertSame(1, $this->checkpoints->lastProcessedLine('resumable-import'));
    }

    public function testResumeIgnoresItemsAtOrBeforeTheCheckpoint(): void
    {
        $this->checkpoints->save('resumed-import', 2);

        $report = $this->runner->run(
            [
                SourceItem::valid(1, $this->payload('old-one', 'Old one')),
                SourceItem::valid(2, $this->payload('old-two', 'Old two')),
                SourceItem::valid(3, $this->payload('next', 'Next')),
            ],
            new MigrationOptions('resumed-import')
        );

        self::assertSame(1, $report->count(MigrationStatus::Created));
        self::assertNull($this->repository->article('old-one'));
        self::assertNotNull($this->repository->article('next'));
        self::assertSame(3, $this->checkpoints->lastProcessedLine('resumed-import'));
    }

    /**
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private function payload(string $sourceId, string $title, array $changes = []): array
    {
        return $changes + [
            'source_id' => $sourceId,
            'title' => $title,
            'body_html' => '<p>Imported body.</p>',
            'status' => 'publish',
            'published_at' => '2025-11-07T14:30:00+00:00',
            'author_email' => 'editor@example.com',
            'slug' => $sourceId,
        ];
    }
}
