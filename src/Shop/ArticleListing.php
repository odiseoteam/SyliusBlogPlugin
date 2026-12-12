<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;

/** The articles readers see, newest first, narrowed down by the page that lists them. */
final class ArticleListing
{
    /**
     * @param ArticleRepositoryInterface<ArticleInterface> $articleRepository
     * @param class-string $categoryClass
     * @param class-string $articleAuthorClass
     */
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ArticleSearchInterface $search,
        private readonly BlogContext $context,
        private readonly string $categoryClass,
        private readonly string $articleAuthorClass,
    ) {
    }

    public function all(): QueryBuilder
    {
        return $this->articleRepository
            ->createVisibleQueryBuilder($this->context->getChannel(), $this->context->getLocaleCode(), $this->context->getNow())
            ->addSelect('image')
            ->leftJoin('o.image', 'image')
            ->orderBy('o.publishedAt', 'DESC')
            ->addOrderBy('o.id', 'DESC')
        ;
    }

    /** Whether readers see the blog in the channel, before listing anything outside its pages. */
    public function isShown(): bool
    {
        return $this->context->isEnabled();
    }

    /** An article readers see, by its code. */
    public function withCode(string $code): ?ArticleInterface
    {
        /** @var ArticleInterface|null $article */
        $article = $this->all()->andWhere('o.code = :code')->setParameter('code', $code)->getQuery()->getOneOrNullResult();

        return $article;
    }

    /**
     * The newest articles, but the one given.
     *
     * @return list<ArticleInterface>
     */
    public function latest(int $limit, ?ArticleInterface $except = null): array
    {
        $queryBuilder = $this->all();
        if (null !== $except?->getId()) {
            $queryBuilder->andWhere('o != :except')->setParameter('except', $except);
        }

        return $this->take($queryBuilder, $limit);
    }

    /**
     * The newest featured articles.
     *
     * @return list<ArticleInterface>
     */
    public function featured(int $limit): array
    {
        return $this->take($this->all()->andWhere('o.featured = true'), $limit);
    }

    /**
     * The first articles of a list.
     *
     * @return list<ArticleInterface>
     */
    public function take(QueryBuilder $queryBuilder, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }

        /** @var list<ArticleInterface> $articles */
        $articles = $queryBuilder->setMaxResults($limit)->getQuery()->getResult();

        return $articles;
    }

    /** @param list<ArticleInterface> $articles */
    public function allBut(array $articles): QueryBuilder
    {
        $queryBuilder = $this->all();
        if ([] !== $articles) {
            $queryBuilder->andWhere('o NOT IN (:shownApart)')->setParameter('shownApart', $articles);
        }

        return $queryBuilder;
    }

    /** In the category or any of its subcategories. */
    public function inCategory(ArticleCategoryInterface $category): QueryBuilder
    {
        return $this->all()
            ->andWhere('EXISTS (SELECT 1 FROM ' . $this->categoryClass . ' listedCategory WHERE listedCategory MEMBER OF o.categories'
                . ' AND listedCategory.root = :categoryRoot AND listedCategory.left >= :categoryLeft AND listedCategory.right <= :categoryRight)')
            ->setParameter('categoryRoot', $category->getRoot() ?? $category)
            ->setParameter('categoryLeft', $category->getLeft())
            ->setParameter('categoryRight', $category->getRight())
        ;
    }

    public function taggedWith(ArticleTagInterface $tag): QueryBuilder
    {
        return $this->all()
            ->andWhere(':tag MEMBER OF o.tags')
            ->setParameter('tag', $tag)
        ;
    }

    public function signedBy(AuthorInterface $author): QueryBuilder
    {
        return $this->all()
            ->andWhere('EXISTS (SELECT 1 FROM ' . $this->articleAuthorClass . ' byline WHERE byline.article = o AND byline.author = :author)')
            ->setParameter('author', $author)
        ;
    }

    public function publishedIn(\DateTimeImmutable $month): QueryBuilder
    {
        $start = $month->modify('first day of this month')->setTime(0, 0);

        return $this->all()
            ->andWhere('o.publishedAt >= :monthStart')
            ->andWhere('o.publishedAt < :monthEnd')
            ->setParameter('monthStart', $start)
            ->setParameter('monthEnd', $start->modify('+1 month'))
        ;
    }

    public function matching(string $phrase): QueryBuilder
    {
        $queryBuilder = $this->all();
        $this->search->apply($queryBuilder, $phrase);

        return $queryBuilder;
    }

    /**
     * A page of articles, as many as the blog of the channel lists per page.
     *
     * @return PagerfantaInterface<ArticleInterface>
     */
    public function paginate(QueryBuilder $queryBuilder, int $page): PagerfantaInterface
    {
        /** @var Pagerfanta<ArticleInterface> $paginator */
        $paginator = new Pagerfanta(new QueryAdapter($queryBuilder));
        $paginator->setMaxPerPage((int) ($this->context->getConfiguration()->getPostsPerPage() ?? 9));
        $paginator->setCurrentPage(max(1, $page));

        return $paginator;
    }
}
