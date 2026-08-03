<?php
/**
 * Plugin Name: Resumable Content Migration
 * Description: Imports legacy articles through WP-CLI with validation, idempotency, and checkpoints.
 * Version: 1.0.0
 * Requires PHP: 8.2
 * Author: Andrew Shon
 * License: MIT
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$autoloader = __DIR__ . '/vendor/autoload.php';

if (! is_readable($autoloader)) {
    return;
}

require_once $autoloader;

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command(
        'content migrate',
        new Portfolio\ContentMigration\WordPress\MigrateCommand()
    );
}
