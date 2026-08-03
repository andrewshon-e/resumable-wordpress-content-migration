<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Infrastructure;

use JsonException;
use Portfolio\ContentMigration\Contract\CheckpointStore;
use RuntimeException;

final class FileCheckpointStore implements CheckpointStore
{
    public function __construct(private readonly string $path)
    {
        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException(sprintf('Unable to create checkpoint directory: %s', $directory));
        }
    }

    public function lastProcessedLine(string $migrationId): int
    {
        if (! is_file($this->path)) {
            return 0;
        }

        $contents = file_get_contents($this->path);
        if ($contents === false) {
            throw new RuntimeException(sprintf('Unable to read checkpoint: %s', $this->path));
        }

        try {
            $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Checkpoint contains invalid JSON.', previous: $exception);
        }

        if (! is_array($data) || ($data['migration_id'] ?? null) !== $migrationId || ! is_int($data['line'] ?? null)) {
            throw new RuntimeException('Checkpoint does not match the requested migration.');
        }

        return max(0, $data['line']);
    }

    public function save(string $migrationId, int $line): void
    {
        $temporaryPath = sprintf('%s.%d.tmp', $this->path, getmypid());
        $json = json_encode(
            ['migration_id' => $migrationId, 'line' => $line],
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        );

        try {
            $bytesWritten = file_put_contents($temporaryPath, $json . PHP_EOL, LOCK_EX);
            if ($bytesWritten === false) {
                throw new RuntimeException(sprintf('Unable to write checkpoint: %s', $temporaryPath));
            }

            if (! rename($temporaryPath, $this->path)) {
                throw new RuntimeException(sprintf('Unable to replace checkpoint: %s', $this->path));
            }
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }
}
