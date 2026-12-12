<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

/** The newest featured articles. */
final class FeaturedArticlesComponent extends AbstractArticleListComponent
{
    protected function kind(): string
    {
        return 'featured';
    }

    protected function find(int $limit): array
    {
        return $this->listing->featured($limit);
    }
}
