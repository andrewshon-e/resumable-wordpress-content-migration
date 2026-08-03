<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

final readonly class StoredArticle
{
    public function __construct(
        public int $postId,
        public string $fingerprint,
    ) {
    }
}
