<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

enum MigrationStatus: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Skipped = 'skipped';
    case Invalid = 'invalid';
    case Failed = 'failed';
    case WouldCreate = 'would_create';
    case WouldUpdate = 'would_update';
}
