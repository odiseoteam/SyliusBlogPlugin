<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Product;

use Sylius\Bundle\MoneyBundle\Formatter\MoneyFormatterInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Component\Locale\Context\LocaleNotFoundException;
use Sylius\Component\Product\Resolver\ProductVariantResolverInterface;

/** The price of the variant the shop shows first, in the base currency of the channel. */
final class ChannelProductPrice implements ProductPriceInterface
{
    public function __construct(
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly ProductVariantResolverInterface $variantResolver,
        private readonly MoneyFormatterInterface $moneyFormatter,
    ) {
    }

    public function format(ProductInterface $product): ?string
    {
        try {
            $channel = $this->channelContext->getChannel();
            $localeCode = $this->localeContext->getLocaleCode();
        } catch (ChannelNotFoundException|LocaleNotFoundException) {
            return null;
        }

        $variant = $this->variantResolver->getVariant($product);
        $currency = $channel instanceof ChannelInterface ? $channel->getBaseCurrency()?->getCode() : null;
        if (!$variant instanceof ProductVariantInterface || !$channel instanceof ChannelInterface || null === $currency) {
            return null;
        }

        $price = $variant->getChannelPricingForChannel($channel)?->getPrice();

        return null === $price ? null : $this->moneyFormatter->format($price, $currency, $localeCode);
    }
}
