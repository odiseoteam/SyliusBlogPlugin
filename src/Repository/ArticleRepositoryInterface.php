<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

/**
 * @template T of ArticleInterface
 * @extends RepositoryInterface<T>
 */
interface ArticleRepositoryInterface extends RepositoryInterface
{
    /** For the admin grid, joined with the translation of the given locale. */
    public function createListQueryBuilder(string $localeCode): QueryBuilder;

    /**
     * The articles readers see: published, with the publication date passed by `$now`, in the channel and
     * joined with their translation in the locale (`translation`). The same rule as `ArticleVisibilityCheckerInterface`.
     */
    public function createVisibleQueryBuilder(ChannelInterface $channel, string $localeCode, \DateTimeInterface $now): QueryBuilder;

    /** @return T|null */
    public function findOneVisibleBySlug(string $slug, ChannelInterface $channel, string $localeCode, \DateTimeInterface $now): ?ArticleInterface;
}
