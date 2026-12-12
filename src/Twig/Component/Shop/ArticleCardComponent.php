<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig\Component\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/** An article in a listing, given or by its code. Nothing is drawn for one readers don't see. */
final class ArticleCardComponent
{
    use HookableComponentTrait;

    public ?ArticleInterface $article = null;

    public ?string $code = null;

    public string $template = '@OdiseoSyliusBlogPlugin/shop/article/card.html.twig';

    /** The level of the title of the card, below the heading of the page or section. */
    public int $headingLevel = 2;

    public function __construct(private readonly ArticleListing $listing)
    {
    }

    #[PostMount]
    public function findByCode(): void
    {
        if (null === $this->article && null !== $this->code && $this->listing->isShown()) {
            $this->article = $this->listing->withCode($this->code);
        }
    }
}
