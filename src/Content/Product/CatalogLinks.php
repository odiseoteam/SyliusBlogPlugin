<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Product;

use Odiseo\SyliusBlogPlugin\Content\Nodes\MarkdownLines;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** The addresses of products and taxons in the shop, and the Markdown of a product. */
final class CatalogLinks
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly ProductPriceInterface $price,
    ) {
    }

    public function product(ProductInterface $product, bool $absolute = false): ?string
    {
        $slug = $product->getSlug();

        return null === $slug ? null : $this->generate('sylius_shop_product_show', $slug, $absolute);
    }

    public function taxon(TaxonInterface $taxon, bool $absolute = false): ?string
    {
        $slug = $taxon->getSlug();

        return null === $slug ? null : $this->generate('sylius_shop_product_index', $slug, $absolute);
    }

    /** Its name, linked to its page, and its price. Empty for a product without a page in the locale. */
    public function markdown(ProductInterface $product): string
    {
        if (null === $product->getSlug()) {
            return '';
        }

        $name = str_replace(['[', ']'], ['\\[', '\\]'], (string) $product->getName());
        $url = $this->product($product, true);
        $price = $this->price->format($product);

        // Outside a request of the shop there is no locale for the address.
        return (null === $url ? $name : sprintf('[%s](%s)', $name, $url)) . (null === $price ? '' : ' — ' . MarkdownLines::escapeInline($price));
    }

    private function generate(string $route, string $slug, bool $absolute): ?string
    {
        try {
            return $this->urlGenerator->generate($route, ['slug' => $slug], $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH);
        } catch (RoutingException) {
            return null;
        }
    }
}
