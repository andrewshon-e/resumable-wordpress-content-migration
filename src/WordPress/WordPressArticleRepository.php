<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\WordPress;

use Portfolio\ContentMigration\Contract\ArticleRepository;
use Portfolio\ContentMigration\Domain\LegacyArticle;
use Portfolio\ContentMigration\Domain\StoredArticle;
use RuntimeException;
use WP_Error;
use WP_User;
use wpdb;

final readonly class WordPressArticleRepository implements ArticleRepository
{
    private const FINGERPRINT_META = '_content_migration_fingerprint';
    private const SOURCE_ID_META_PREFIX = '_content_migration_source_';

    public function __construct(
        private wpdb $database,
        private string $postType = 'post',
    ) {
    }

    public function findBySourceId(string $sourceId): ?StoredArticle
    {
        $sourceMetaKey = $this->sourceMetaKey($sourceId);
        $sql = $this->database->prepare(
            'SELECT posts.ID
             FROM %i AS posts
             INNER JOIN %i AS source_meta
                ON source_meta.post_id = posts.ID
             WHERE source_meta.meta_key = %s
                AND source_meta.meta_value = %s
                AND posts.post_type = %s
             LIMIT 2',
            $this->database->posts,
            $this->database->postmeta,
            $sourceMetaKey,
            $sourceId,
            $this->postType
        );

        /** @var list<numeric-string|int> $postIds */
        $postIds = $this->database->get_col($sql);
        $this->throwOnDatabaseError();

        if ($postIds === []) {
            return null;
        }

        if (count($postIds) > 1) {
            throw new RuntimeException(sprintf('Multiple posts use source ID %s.', $sourceId));
        }

        $postId = (int) $postIds[0];
        $fingerprint = get_post_meta($postId, self::FINGERPRINT_META, true);

        return new StoredArticle(
            $postId,
            is_string($fingerprint) ? $fingerprint : ''
        );
    }

    public function insert(LegacyArticle $article, string $fingerprint): int
    {
        $result = wp_insert_post($this->toPostData($article), true);
        if ($result instanceof WP_Error) {
            throw new RuntimeException($result->get_error_message());
        }

        $postId = (int) $result;

        if (! add_post_meta($postId, $this->sourceMetaKey($article->sourceId), $article->sourceId, true)) {
            $deleted = wp_delete_post($postId, true);
            if ($deleted === false) {
                throw new RuntimeException(
                    sprintf('Unable to store the source ID or remove orphaned post %d.', $postId)
                );
            }

            throw new RuntimeException('Unable to store the source ID; the new post was rolled back.');
        }

        if (! add_post_meta($postId, self::FINGERPRINT_META, $fingerprint, true)) {
            throw new RuntimeException(
                sprintf('Unable to store the fingerprint for post %d; the next run will retry it.', $postId)
            );
        }

        return $postId;
    }

    public function update(int $postId, LegacyArticle $article, string $fingerprint): void
    {
        $result = wp_update_post(['ID' => $postId] + $this->toPostData($article), true);
        if ($result instanceof WP_Error) {
            throw new RuntimeException($result->get_error_message());
        }

        update_post_meta($postId, self::FINGERPRINT_META, $fingerprint);
        $this->throwOnDatabaseError();
    }

    /**
     * @return array{
     *     post_author: int,
     *     post_content: string,
     *     post_date: string,
     *     post_date_gmt: string,
     *     post_name: string,
     *     post_status: string,
     *     post_title: string,
     *     post_type: string
     * }
     */
    private function toPostData(LegacyArticle $article): array
    {
        $author = get_user_by('email', $article->authorEmail);
        if (! $author instanceof WP_User) {
            throw new RuntimeException(sprintf('No WordPress user matches %s.', $article->authorEmail));
        }

        $publishedAtGmt = $article->publishedAt->format('Y-m-d H:i:s');

        return [
            'post_author' => $author->ID,
            'post_content' => wp_slash(wp_kses_post($article->bodyHtml)),
            'post_date' => get_date_from_gmt($publishedAtGmt),
            'post_date_gmt' => $publishedAtGmt,
            'post_name' => sanitize_title($article->slug),
            'post_status' => $article->status->value,
            'post_title' => wp_slash(sanitize_text_field($article->title)),
            'post_type' => $this->postType,
        ];
    }

    private function throwOnDatabaseError(): void
    {
        if ($this->database->last_error !== '') {
            throw new RuntimeException($this->database->last_error);
        }
    }

    /**
     * WordPress indexes meta_key but not the complete meta_value column. Hashing the
     * external ID into the private key keeps lookups indexable; the original ID is
     * retained as the value so a theoretical hash collision is still detectable.
     */
    private function sourceMetaKey(string $sourceId): string
    {
        return self::SOURCE_ID_META_PREFIX . hash('sha256', $sourceId);
    }
}
