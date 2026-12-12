<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Sylius\Bundle\UiBundle\Twig\Component\TemplatePropTrait;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/** The newest articles readers see, without the one they are reading. */
final class LatestArticlesComponent
{
    use HookableComponentTrait;
    use TemplatePropTrait;

    public const MAX_LIMIT = 12;

    public int $limit = 3;

    public ?ArticleInterface $exclude = null;

    public function __construct(private readonly ArticleListing $listing)
    {
    }

    /** @return list<ArticleInterface> */
    #[ExposeInTemplate(name: 'articles')]
    public function getArticles(): array
    {
        return $this->listing->latest(min($this->limit, self::MAX_LIMIT), $this->exclude);
    }
}
