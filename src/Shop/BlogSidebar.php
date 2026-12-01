<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;

/**
 * What the sidebar of the listings links to: the categories and tags written in the locale, the tags only
 * when some article readers see has them, and the months with articles.
 *
 * @phpstan-type CategoryNode array{name: string, slug: string, children: list<mixed>}
 */
final class BlogSidebar
{
    /**
     * @param ArticleRepositoryInterface<ArticleInterface> $articleRepository
     * @param class-string $categoryClass
     * @param class-string $tagClass
     */
    public function __construct(
        private readonly EntityManagerInterface $manager,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly BlogContext $context,
        private readonly string $categoryClass,
        private readonly string $tagClass,
    ) {
    }

    /** @return list<CategoryNode> The tree, in its order. A subcategory whose parent is not written in the locale is a root. */
    public function getCategories(): array
    {
        /** @var list<array{id: int|string, parentId: int|string|null, name: string, slug: string}> $rows */
        $rows = $this->manager->createQueryBuilder()
            ->select('category.id AS id', 'IDENTITY(category.parent) AS parentId', 'translation.name AS name', 'translation.slug AS slug')
            ->from($this->categoryClass, 'category')
            ->innerJoin('category.translations', 'translation', 'WITH', 'translation.locale = :localeCode')
            ->orderBy('category.root')
            ->addOrderBy('category.left')
            ->setParameter('localeCode', $this->context->getLocaleCode())
            ->getQuery()
            ->getArrayResult()
        ;

        $nodes = [];
        foreach ($rows as $row) {
            $nodes[(int) $row['id']] = ['name' => $row['name'], 'slug' => $row['slug'], 'parentId' => null === $row['parentId'] ? null : (int) $row['parentId'], 'children' => []];
        }

        // Children are attached from the deepest, so each parent takes them complete.
        $roots = [];
        foreach (array_reverse(array_keys($nodes), true) as $id) {
            $parentId = $nodes[$id]['parentId'];
            if (null !== $parentId && isset($nodes[$parentId])) {
                array_unshift($nodes[$parentId]['children'], $this->node($nodes[$id]));

                continue;
            }

            array_unshift($roots, $this->node($nodes[$id]));
        }

        return $roots;
    }

    /** @return list<array{name: string, slug: string}> By name. */
    public function getTags(): array
    {
        $visible = $this->visibleArticles()->select('o.id')->andWhere('tag MEMBER OF o.tags');

        $queryBuilder = $this->manager->createQueryBuilder()
            ->select('tagTranslation.name AS name', 'tagTranslation.slug AS slug')
            ->from($this->tagClass, 'tag')
            ->innerJoin('tag.translations', 'tagTranslation', 'WITH', 'tagTranslation.locale = :localeCode')
            ->andWhere('EXISTS (' . $visible->getDQL() . ')')
            ->orderBy('tagTranslation.name')
        ;
        $queryBuilder->setParameters($visible->getParameters());

        /** @var list<array{name: string, slug: string}> $tags */
        $tags = $queryBuilder->getQuery()->getArrayResult();

        return $tags;
    }

    /** @return list<array{month: \DateTimeImmutable, count: int}> The newest first. */
    public function getMonths(): array
    {
        /** @var list<array{publishedAt: \DateTimeInterface}> $rows */
        $rows = $this->visibleArticles()
            ->select('o.publishedAt AS publishedAt')
            ->orderBy('o.publishedAt', 'DESC')
            ->getQuery()
            ->getArrayResult()
        ;

        // Grouped here and not in SQL, where extracting the month is not portable.
        $months = [];
        foreach ($rows as $row) {
            $key = $row['publishedAt']->format('Y-m');
            $months[$key] ??= ['month' => new \DateTimeImmutable($key . '-01'), 'count' => 0];
            ++$months[$key]['count'];
        }

        return array_values($months);
    }

    private function visibleArticles(): QueryBuilder
    {
        return $this->articleRepository->createVisibleQueryBuilder($this->context->getChannel(), $this->context->getLocaleCode(), $this->context->getNow());
    }

    /**
     * @param array{name: string, slug: string, parentId: int|null, children: list<mixed>} $node
     *
     * @return CategoryNode
     */
    private function node(array $node): array
    {
        return ['name' => $node['name'], 'slug' => $node['slug'], 'children' => $node['children']];
    }
}
