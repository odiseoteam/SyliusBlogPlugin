<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Product;

use Sylius\Component\Core\Model\ProductInterface;

/** The price a product shows in the current channel, formatted, for the text versions of a content. */
interface ProductPriceInterface
{
    /** Null outside a channel, or for a product without a price in it. */
    public function format(ProductInterface $product): ?string;
}
