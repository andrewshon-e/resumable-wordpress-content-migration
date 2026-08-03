<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests;

use PHPUnit\Framework\TestCase;
use Portfolio\ContentMigration\Infrastructure\JsonLinesArticleSource;

final class JsonLinesArticleSourceTest extends TestCase
{
    private string $sourcePath;

    protected function setUp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'migration-source-');
        self::assertIsString($path);
        $this->sourcePath = $path;
    }

    protected function tearDown(): void
    {
        if (isset($this->sourcePath) && is_file($this->sourcePath)) {
            unlink($this->sourcePath);
        }
    }

    public function testStreamsValidAndInvalidLinesWithoutStopping(): void
    {
        file_put_contents(
            $this->sourcePath,
            "\n{\"source_id\":\"one\"}\nnot-json\n[\"not\",\"an\",\"object\"]\n"
        );

        $items = iterator_to_array(new JsonLinesArticleSource($this->sourcePath), false);

        self::assertCount(3, $items);
        self::assertSame(2, $items[0]->line);
        self::assertTrue($items[0]->isValid());
        self::assertSame(3, $items[1]->line);
        self::assertFalse($items[1]->isValid());
        self::assertSame(4, $items[2]->line);
        self::assertSame('Each line must be a JSON object.', $items[2]->error());
    }
}
