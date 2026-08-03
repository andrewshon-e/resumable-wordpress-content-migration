<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Contract;

use Portfolio\ContentMigration\Domain\LegacyArticle;
use Portfolio\ContentMigration\Domain\StoredArticle;

interface ArticleRepository
{
    public function findBySourceId(string $sourceId): ?StoredArticle;

    public function insert(LegacyArticle $article, string $fingerprint): int;

    public function update(int $postId, LegacyArticle $article, string $fingerprint): void;
}
