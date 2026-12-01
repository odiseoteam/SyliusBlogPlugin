<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

/**
 * Versions go from the newest to the oldest.
 *
 * @template T of ArticleVersionInterface
 * @extends RepositoryInterface<T>
 */
interface ArticleVersionRepositoryInterface extends RepositoryInterface
{
    public function createListQueryBuilder(int|string $articleId): QueryBuilder;

    public function findLatest(ArticleInterface $article): ?ArticleVersionInterface;

    public function findOneByArticle(int|string $id, int|string $articleId): ?ArticleVersionInterface;

    /** The version saved right before this one. */
    public function findPrevious(ArticleVersionInterface $version): ?ArticleVersionInterface;

    /** The version saved right after this one. */
    public function findNext(ArticleVersionInterface $version): ?ArticleVersionInterface;

    /** Deletes the oldest versions of the article past the newest `$keep`. */
    public function removeOldest(ArticleInterface $article, int $keep): void;
}
