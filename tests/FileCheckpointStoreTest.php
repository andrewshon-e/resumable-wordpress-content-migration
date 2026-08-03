<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests;

use PHPUnit\Framework\TestCase;
use Portfolio\ContentMigration\Infrastructure\FileCheckpointStore;
use RuntimeException;

final class FileCheckpointStoreTest extends TestCase
{
    private string $directory;

    private string $checkpointPath;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/migration-checkpoint-' . bin2hex(random_bytes(8));
        $this->checkpointPath = $this->directory . '/state.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->checkpointPath)) {
            unlink($this->checkpointPath);
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testPersistsAndReplacesTheLastCompletedLine(): void
    {
        $store = new FileCheckpointStore($this->checkpointPath);

        self::assertSame(0, $store->lastProcessedLine('nightly-import'));

        $store->save('nightly-import', 12);
        $store->save('nightly-import', 18);

        self::assertSame(18, $store->lastProcessedLine('nightly-import'));
        self::assertStringContainsString('"line": 18', (string) file_get_contents($this->checkpointPath));
    }

    public function testRejectsAFileBelongingToAnotherMigration(): void
    {
        $store = new FileCheckpointStore($this->checkpointPath);
        $store->save('first-import', 4);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Checkpoint does not match the requested migration.');

        $store->lastProcessedLine('second-import');
    }
}
