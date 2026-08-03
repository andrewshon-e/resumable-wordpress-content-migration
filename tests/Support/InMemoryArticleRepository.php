<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Tests\Support;

use Portfolio\ContentMigration\Contract\ArticleRepository;
use Portfolio\ContentMigration\Domain\LegacyArticle;
use Portfolio\ContentMigration\Domain\StoredArticle;
use RuntimeException;

final class InMemoryArticleRepository implements ArticleRepository
{
    /** @var array<string, StoredArticle> */
    private array $storedBySourceId = [];

    /** @var array<int, LegacyArticle> */
    private array $articlesByPostId = [];

    private int $nextPostId = 100;

    public ?string $failOnSourceId = null;

    public int $insertCalls = 0;

    public int $updateCalls = 0;

    public function findBySourceId(string $sourceId): ?StoredArticle
    {
        if ($this->failOnSourceId === $sourceId) {
            throw new RuntimeException('Simulated database outage.');
        }

        return $this->storedBySourceId[$sourceId] ?? null;
    }

    public function insert(LegacyArticle $article, string $fingerprint): int
    {
        ++$this->insertCalls;
        $postId = $this->nextPostId++;
        $this->storedBySourceId[$article->sourceId] = new StoredArticle($postId, $fingerprint);
        $this->articlesByPostId[$postId] = $article;

        return $postId;
    }

    public function update(int $postId, LegacyArticle $article, string $fingerprint): void
    {
        ++$this->updateCalls;
        $this->storedBySourceId[$article->sourceId] = new StoredArticle($postId, $fingerprint);
        $this->articlesByPostId[$postId] = $article;
    }

    public function seed(LegacyArticle $article, ?string $fingerprint = null): int
    {
        return $this->insert($article, $fingerprint ?? $article->fingerprint());
    }

    public function article(string $sourceId): ?LegacyArticle
    {
        $stored = $this->storedBySourceId[$sourceId] ?? null;

        return $stored === null ? null : $this->articlesByPostId[$stored->postId];
    }
}
