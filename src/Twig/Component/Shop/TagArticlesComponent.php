<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleTagRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/** The newest articles with a tag, given or by its code. */
final class TagArticlesComponent extends AbstractArticleListComponent
{
    public ArticleTagInterface|string|null $tag = null;

    /** @param ArticleTagRepositoryInterface<ArticleTagInterface> $tagRepository */
    public function __construct(
        ArticleListing $listing,
        private readonly ArticleTagRepositoryInterface $tagRepository,
    ) {
        parent::__construct($listing);
    }

    #[PostMount]
    public function findByCode(): void
    {
        if (is_string($this->tag)) {
            $this->tag = $this->tagRepository->findOneBy(['code' => $this->tag]);
        }
    }

    protected function kind(): string
    {
        return 'tag';
    }

    protected function find(int $limit): array
    {
        return $this->tag instanceof ArticleTagInterface ? $this->listing->take($this->listing->taggedWith($this->tag), $limit) : [];
    }
}
