<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

final readonly class LegacyArticle
{
    private const MAX_SOURCE_ID_BYTES = 191;

    public function __construct(
        public string $sourceId,
        public string $title,
        public string $bodyHtml,
        public ArticleStatus $status,
        public DateTimeImmutable $publishedAt,
        public string $authorEmail,
        public string $slug,
    ) {
        if ($sourceId === '' || strlen($sourceId) > self::MAX_SOURCE_ID_BYTES) {
            throw new InvalidArgumentException('source_id must contain between 1 and 191 bytes.');
        }

        if ($title === '') {
            throw new InvalidArgumentException('title must not be empty.');
        }

        if (filter_var($authorEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('author_email must be a valid email address.');
        }

        if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new InvalidArgumentException('slug must contain lowercase letters, numbers, and hyphens only.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $sourceId = self::requiredString($payload, 'source_id');
        $title = self::requiredString($payload, 'title');
        $bodyHtml = self::requiredString($payload, 'body_html', allowEmpty: true, trimValue: false);
        $statusValue = self::requiredString($payload, 'status');
        $publishedAtValue = self::requiredString($payload, 'published_at');
        $authorEmail = self::requiredString($payload, 'author_email');
        $slug = self::requiredString($payload, 'slug');

        $status = ArticleStatus::tryFrom($statusValue);
        if ($status === null) {
            throw new InvalidArgumentException('status must be draft, private, or publish.');
        }

        $publishedAt = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $publishedAtValue);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($publishedAt === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            throw new InvalidArgumentException('published_at must be an RFC 3339 timestamp.');
        }

        return new self(
            sourceId: $sourceId,
            title: $title,
            bodyHtml: $bodyHtml,
            status: $status,
            publishedAt: $publishedAt->setTimezone(new DateTimeZone('UTC')),
            authorEmail: strtolower($authorEmail),
            slug: $slug,
        );
    }

    public function fingerprint(): string
    {
        $canonicalData = [
            'author_email' => $this->authorEmail,
            'body_html' => $this->bodyHtml,
            'published_at' => $this->publishedAt->format(DateTimeInterface::ATOM),
            'slug' => $this->slug,
            'source_id' => $this->sourceId,
            'status' => $this->status->value,
            'title' => $this->title,
        ];

        $json = json_encode(
            $canonicalData,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return hash('sha256', $json);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function requiredString(
        array $payload,
        string $key,
        bool $allowEmpty = false,
        bool $trimValue = true,
    ): string
    {
        if (! array_key_exists($key, $payload) || ! is_string($payload[$key])) {
            throw new InvalidArgumentException(sprintf('%s must be a string.', $key));
        }

        $value = $trimValue ? trim($payload[$key]) : $payload[$key];
        if (! $allowEmpty && $value === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', $key));
        }

        return $value;
    }
}
