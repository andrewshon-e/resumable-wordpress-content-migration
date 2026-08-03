<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Portfolio\ContentMigration\Domain\LegacyArticle;

final class LegacyArticleTest extends TestCase
{
    public function testFingerprintUsesTheNormalizedInstant(): void
    {
        $newYorkTime = LegacyArticle::fromArray(
            $this->payload(['published_at' => '2025-11-07T09:30:00-05:00'])
        );
        $utcTime = LegacyArticle::fromArray(
            $this->payload(['published_at' => '2025-11-07T14:30:00+00:00'])
        );

        self::assertSame($newYorkTime->fingerprint(), $utcTime->fingerprint());
    }

    public function testFingerprintChangesWhenMigratedContentChanges(): void
    {
        $first = LegacyArticle::fromArray($this->payload());
        $second = LegacyArticle::fromArray($this->payload(['title' => 'A revised title']));

        self::assertNotSame($first->fingerprint(), $second->fingerprint());
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalidPayloadProvider')]
    public function testRejectsInvalidPayloads(array $changes, string $expectedMessage): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        LegacyArticle::fromArray($this->payload($changes));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidPayloadProvider(): iterable
    {
        yield 'unknown status' => [['status' => 'archived'], 'status must be draft, private, or publish.'];
        yield 'invalid timestamp' => [['published_at' => 'next Thursday'], 'published_at must be an RFC 3339 timestamp.'];
        yield 'invalid email' => [['author_email' => 'not-an-email'], 'author_email must be a valid email address.'];
        yield 'unsafe slug' => [['slug' => '../unexpected'], 'slug must contain lowercase letters, numbers, and hyphens only.'];
    }

    /**
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private function payload(array $changes = []): array
    {
        return $changes + [
            'source_id' => 'legacy-1001',
            'title' => 'A practical guide to civic data',
            'body_html' => '<p>Imported body.</p>',
            'status' => 'publish',
            'published_at' => '2025-11-07T14:30:00+00:00',
            'author_email' => 'editor@example.com',
            'slug' => 'practical-guide-civic-data',
        ];
    }
}
