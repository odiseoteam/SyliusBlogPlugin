<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\BlogChannelConfigurationInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Who reads the blog: the channel, its blog settings, the locale and the moment. */
final class BlogContext
{
    public function __construct(
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly BlogChannelConfigurationProviderInterface $configurationProvider,
        private readonly ClockInterface $clock,
    ) {
    }

    public function getChannel(): ChannelInterface
    {
        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();

        return $channel;
    }

    public function getLocaleCode(): string
    {
        return $this->localeContext->getLocaleCode();
    }

    public function getNow(): \DateTimeImmutable
    {
        return $this->clock->now();
    }

    public function isEnabled(): bool
    {
        return $this->configurationProvider->getConfiguration($this->getChannel())->isEnabled();
    }

    /** The settings of the blog in the channel; a 404 when the blog is off there. */
    public function getConfiguration(): BlogChannelConfigurationInterface
    {
        $configuration = $this->configurationProvider->getConfiguration($this->getChannel());
        if (!$configuration->isEnabled()) {
            throw new NotFoundHttpException('The blog is not enabled in this channel.');
        }

        return $configuration;
    }
}
