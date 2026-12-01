<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Doctrine\ORM\QueryBuilder;

/**
 * Looks for the phrase in the title, the excerpt and the plain text, with a `LIKE` that works on
 * MySQL, MariaDB and PostgreSQL. The `%` and `_` the reader types are taken literally: they are escaped
 * with `!`, which both read the same, unlike a backslash.
 */
final class LikeArticleSearch implements ArticleSearchInterface
{
    public function apply(QueryBuilder $queryBuilder, string $phrase): void
    {
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($phrase)) . '%';

        $queryBuilder
            ->andWhere($queryBuilder->expr()->orX(
                "LOWER(translation.title) LIKE :searchPhrase ESCAPE '!'",
                "LOWER(translation.excerpt) LIKE :searchPhrase ESCAPE '!'",
                "LOWER(translation.plainText) LIKE :searchPhrase ESCAPE '!'",
            ))
            ->setParameter('searchPhrase', $pattern)
        ;
    }
}
