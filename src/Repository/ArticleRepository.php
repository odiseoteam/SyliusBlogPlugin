<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Sylius\Component\Channel\Model\ChannelInterface;

/**
 * @template T of ArticleInterface
 * @implements ArticleRepositoryInterface<T>
 */
class ArticleRepository extends EntityRepository implements ArticleRepositoryInterface
{
    public function createListQueryBuilder(string $localeCode): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.translations', 'translation', 'WITH', 'translation.locale = :localeCode')
            ->setParameter('localeCode', $localeCode)
        ;
    }

    public function createVisibleQueryBuilder(ChannelInterface $channel, string $localeCode, \DateTimeInterface $now): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->addSelect('translation')
            ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :localeCode')
            ->andWhere('o.state = :published')
            ->andWhere('o.publishedAt <= :now')
            ->andWhere(':channel MEMBER OF o.channels')
            ->setParameter('localeCode', $localeCode)
            ->setParameter('published', ArticleInterface::STATE_PUBLISHED)
            ->setParameter('now', $now)
            ->setParameter('channel', $channel)
        ;
    }

    public function findOneVisibleBySlug(string $slug, ChannelInterface $channel, string $localeCode, \DateTimeInterface $now): ?ArticleInterface
    {
        /** @var T|null $article */
        $article = $this->createVisibleQueryBuilder($channel, $localeCode, $now)
            ->andWhere('translation.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $article;
    }
}
