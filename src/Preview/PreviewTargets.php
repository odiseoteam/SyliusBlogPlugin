<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Preview;

use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Component\Core\Model\ChannelInterface;

/** Where an article can be previewed. */
final class PreviewTargets
{
    public function __construct(private readonly BlogChannelConfigurationProviderInterface $configurationProvider)
    {
    }

    /**
     * The channels of the article that show the blog, in each of their languages the article is written in.
     * None when it is archived.
     *
     * @return list<array{channel: ChannelInterface, locale: string}>
     */
    public function of(ArticleInterface $article): array
    {
        if (ArticleInterface::STATE_ARCHIVED === $article->getState()) {
            return [];
        }

        $targets = [];
        foreach ($article->getChannels() as $channel) {
            if (!$channel instanceof ChannelInterface || !$channel->isEnabled() || !$this->configurationProvider->getConfiguration($channel)->isEnabled()) {
                continue;
            }

            foreach ($channel->getLocales() as $locale) {
                $localeCode = (string) $locale->getCode();
                if ($article->getTranslations()->containsKey($localeCode)) {
                    $targets[] = ['channel' => $channel, 'locale' => $localeCode];
                }
            }
        }

        return $targets;
    }

    /** The channel with that code, when the article can be previewed there in that language. */
    public function find(ArticleInterface $article, string $channelCode, string $localeCode): ?ChannelInterface
    {
        foreach ($this->of($article) as ['channel' => $channel, 'locale' => $locale]) {
            if ($channel->getCode() === $channelCode && $locale === $localeCode) {
                return $channel;
            }
        }

        return null;
    }
}
