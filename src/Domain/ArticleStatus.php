<?php

declare(strict_types=1);

namespace Portfolio\ContentMigration\Domain;

enum ArticleStatus: string
{
    case Draft = 'draft';
    case Private = 'private';
    case Publish = 'publish';
}
