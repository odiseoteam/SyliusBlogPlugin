<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * The id orders the versions: two saves in the same second keep their order.
 *
 * @template T of ArticleVersionInterface
 * @implements ArticleVersionRepositoryInterface<T>
 */
class ArticleVersionRepository extends EntityRepository implements ArticleVersionRepositoryInterface
{
    public function createListQueryBuilder(int|string $articleId): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->addSelect('adminUser')
            ->leftJoin('o.adminUser', 'adminUser')
            ->andWhere('o.article = :article')
            ->setParameter('article', $articleId)
            ->addOrderBy('o.id', 'DESC')
        ;
    }

    public function findLatest(ArticleInterface $article): ?ArticleVersionInterface
    {
        /** @var ArticleVersionInterface|null $version */
        $version = $this->createQueryBuilder('o')
            ->andWhere('o.article = :article')
            ->setParameter('article', $article)
            ->addOrderBy('o.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $version;
    }

    public function findOneByArticle(int|string $id, int|string $articleId): ?ArticleVersionInterface
    {
        /** @var ArticleVersionInterface|null $version */
        $version = $this->createQueryBuilder('o')
            ->andWhere('o.id = :id')
            ->andWhere('o.article = :article')
            ->setParameter('id', $id)
            ->setParameter('article', $articleId)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $version;
    }

    public function findPrevious(ArticleVersionInterface $version): ?ArticleVersionInterface
    {
        return $this->findSibling($version, '<', 'DESC');
    }

    public function findNext(ArticleVersionInterface $version): ?ArticleVersionInterface
    {
        return $this->findSibling($version, '>', 'ASC');
    }

    public function removeOldest(ArticleInterface $article, int $keep): void
    {
        /** @var list<int> $ids */
        $ids = $this->createQueryBuilder('o')
            ->select('o.id')
            ->andWhere('o.article = :article')
            ->setParameter('article', $article)
            ->addOrderBy('o.id', 'DESC')
            ->setFirstResult($keep)
            ->getQuery()
            ->getSingleColumnResult()
        ;

        if ([] === $ids) {
            return;
        }

        $this->createQueryBuilder('o')
            ->delete()
            ->andWhere('o.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->execute()
        ;
    }

    private function findSibling(ArticleVersionInterface $version, string $operator, string $order): ?ArticleVersionInterface
    {
        /** @var ArticleVersionInterface|null $sibling */
        $sibling = $this->createQueryBuilder('o')
            ->andWhere('o.article = :article')
            ->andWhere(sprintf('o.id %s :id', $operator))
            ->setParameter('article', $version->getArticle())
            ->setParameter('id', $version->getId())
            ->addOrderBy('o.id', $order)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $sibling;
    }
}
