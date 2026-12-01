<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Doctrine\ORM\QueryBuilder;

/**
 * Narrows the articles readers see to those about a phrase. The query builder comes from
 * `ArticleRepositoryInterface::createVisibleQueryBuilder()`, with its `o` and `translation` aliases.
 * Replace the service to search with a search engine.
 */
interface ArticleSearchInterface
{
    /** Shorter phrases are not searched. */
    public const MIN_LENGTH = 3;

    public function apply(QueryBuilder $queryBuilder, string $phrase): void;
}
