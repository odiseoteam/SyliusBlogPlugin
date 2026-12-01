<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Component\Channel\Model\ChannelInterface;
use Symfony\Component\Clock\ClockInterface;

final class ArticleVisibilityChecker implements ArticleVisibilityCheckerInterface
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function isVisible(ArticleInterface $article, ChannelInterface $channel, string $localeCode): bool
    {
        $publishedAt = $article->getPublishedAt();

        return ArticleInterface::STATE_PUBLISHED === $article->getState() &&
            null !== $publishedAt &&
            $publishedAt <= $this->clock->now() &&
            $article->hasChannel($channel) &&
            $article->getTranslations()->containsKey($localeCode)
        ;
    }

    public function isScheduled(ArticleInterface $article): bool
    {
        $publishedAt = $article->getPublishedAt();

        return ArticleInterface::STATE_PUBLISHED === $article->getState() &&
            null !== $publishedAt &&
            $publishedAt > $this->clock->now()
        ;
    }
}
