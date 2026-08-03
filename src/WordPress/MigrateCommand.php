<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\WordPress;

use Portfolio\ContentMigration\Domain\MigrationOptions;
use Portfolio\ContentMigration\Infrastructure\FileCheckpointStore;
use Portfolio\ContentMigration\Infrastructure\JsonLinesArticleSource;
use Portfolio\ContentMigration\MigrationRunner;
use WP_CLI;

final class MigrateCommand
{
    /**
     * Imports newline-delimited JSON articles into WordPress.
     *
     * ## OPTIONS
     *
     * <source>
     * : Absolute path to a JSONL source file.
     *
     * [--id=<migration-id>]
     * : Stable identifier used to resume a migration. Defaults to the source filename.
     *
     * [--checkpoint=<path>]
     * : Checkpoint file path. Defaults to WP_CONTENT_DIR/migration-checkpoints/<id>.json.
     *
     * [--post-type=<post-type>]
     * : Destination post type. Defaults to post.
     *
     * [--dry-run]
     * : Validate input and report changes without writing posts or checkpoints.
     *
     * ## EXAMPLES
     *
     *     wp content migrate /srv/import/articles.jsonl --id=articles-2026-08
     *     wp content migrate /srv/import/articles.jsonl --dry-run
     *
     * @param list<string>         $args       Positional arguments.
     * @param array<string, mixed> $assocArgs  Named arguments.
     */
    public function __invoke(array $args, array $assocArgs): void
    {
        global $wpdb;
        /** @var \wpdb $wpdb */

        $sourcePath = $args[0] ?? '';
        if ($sourcePath === '') {
            WP_CLI::error('A JSONL source path is required.');
        }

        $migrationId = $this->stringArgument(
            $assocArgs,
            'id',
            (string) pathinfo($sourcePath, PATHINFO_FILENAME)
        );
        $checkpointPath = $this->stringArgument(
            $assocArgs,
            'checkpoint',
            WP_CONTENT_DIR . '/migration-checkpoints/' . sanitize_file_name($migrationId) . '.json'
        );
        $postType = $this->stringArgument($assocArgs, 'post-type', 'post');
        $dryRun = array_key_exists('dry-run', $assocArgs);

        if (! post_type_exists($postType)) {
            WP_CLI::error(sprintf('Unknown post type: %s', $postType));
        }

        $runner = new MigrationRunner(
            new WordPressArticleRepository($wpdb, $postType),
            new FileCheckpointStore($checkpointPath),
            new WpCliObserver()
        );

        $report = $runner->run(
            new JsonLinesArticleSource($sourcePath),
            new MigrationOptions($migrationId, $dryRun)
        );

        \WP_CLI\Utils\format_items(
            'table',
            array_map(
                /** @return array{status: string, count: int} */
                static fn (string $status, int $count): array => ['status' => $status, 'count' => $count],
                array_keys($report->toArray()),
                array_values($report->toArray())
            ),
            ['status', 'count']
        );

        if ($report->hasFailed()) {
            WP_CLI::halt(1);
        }

        WP_CLI::success($dryRun ? 'Dry run completed.' : 'Migration completed.');
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function stringArgument(array $arguments, string $name, string $default): string
    {
        $value = $arguments[$name] ?? $default;
        if (! is_string($value) || $value === '') {
            WP_CLI::error(sprintf('--%s must be a non-empty string.', $name));

            // WP-CLI exits above by default. The fallback supports test loggers that capture exits.
            return $default;
        }

        return $value;
    }
}
