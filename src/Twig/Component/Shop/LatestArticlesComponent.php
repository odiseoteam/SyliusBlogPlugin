<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;

/** The newest articles, without the one given in `exclude`. */
final class LatestArticlesComponent extends AbstractArticleListComponent
{
    public ?ArticleInterface $exclude = null;

    protected function kind(): string
    {
        return 'latest';
    }

    protected function find(int $limit): array
    {
        return $this->listing->latest($limit, $this->exclude);
    }
}
