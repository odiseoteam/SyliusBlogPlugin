<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/** Articles readers see, for any page of the store. None where the blog is disabled. */
abstract class AbstractArticleListComponent
{
    use HookableComponentTrait;

    public const MAX_LIMIT = 12;

    public int $limit = 3;

    public string $template = '@OdiseoSyliusBlogPlugin/shop/article/list.html.twig';

    public function __construct(protected readonly ArticleListing $listing)
    {
    }

    /** @return list<ArticleInterface> */
    #[ExposeInTemplate(name: 'articles')]
    public function getArticles(): array
    {
        if (!$this->listing->isShown()) {
            return [];
        }

        return $this->find(max(0, min($this->limit, self::MAX_LIMIT)));
    }

    /** `latest`, `featured`, `category` or `tag`: what the template titles, links and marks the list with. */
    #[ExposeInTemplate(name: 'kind')]
    public function getKind(): string
    {
        return $this->kind();
    }

    abstract protected function kind(): string;

    /** @return list<ArticleInterface> */
    abstract protected function find(int $limit): array;
}
