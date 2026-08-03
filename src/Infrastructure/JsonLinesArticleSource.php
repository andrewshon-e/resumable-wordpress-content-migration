<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Infrastructure;

use Generator;
use IteratorAggregate;
use JsonException;
use Portfolio\ContentMigration\Domain\SourceItem;
use RuntimeException;
use SplFileObject;

/** @implements IteratorAggregate<int, SourceItem> */
final readonly class JsonLinesArticleSource implements IteratorAggregate
{
    public function __construct(private string $path)
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException(sprintf('Source is not a readable file: %s', $path));
        }
    }

    /** @return Generator<int, SourceItem> */
    public function getIterator(): Generator
    {
        $file = new SplFileObject($this->path, 'rb');
        $lineNumber = 0;

        while (! $file->eof()) {
            $rawLine = $file->fgets();
            ++$lineNumber;
            $line = trim($rawLine);

            if ($line === '') {
                continue;
            }

            try {
                $payload = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                if (! is_array($payload) || array_is_list($payload)) {
                    yield SourceItem::invalid($lineNumber, 'Each line must be a JSON object.');
                    continue;
                }

                /** @var array<string, mixed> $payload */
                yield SourceItem::valid($lineNumber, $payload);
            } catch (JsonException $exception) {
                yield SourceItem::invalid($lineNumber, 'Invalid JSON: ' . $exception->getMessage());
            }
        }
    }
}
