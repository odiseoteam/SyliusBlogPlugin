<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleCategoryRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/** The newest articles of a category, given or by its code, with those of its subcategories. */
final class CategoryArticlesComponent extends AbstractArticleListComponent
{
    public ArticleCategoryInterface|string|null $category = null;

    /** @param ArticleCategoryRepositoryInterface<ArticleCategoryInterface> $categoryRepository */
    public function __construct(
        ArticleListing $listing,
        private readonly ArticleCategoryRepositoryInterface $categoryRepository,
    ) {
        parent::__construct($listing);
    }

    #[PostMount]
    public function findByCode(): void
    {
        if (is_string($this->category)) {
            $this->category = $this->categoryRepository->findOneBy(['code' => $this->category]);
        }
    }

    protected function kind(): string
    {
        return 'category';
    }

    protected function find(int $limit): array
    {
        return $this->category instanceof ArticleCategoryInterface ? $this->listing->take($this->listing->inCategory($this->category), $limit) : [];
    }
}
