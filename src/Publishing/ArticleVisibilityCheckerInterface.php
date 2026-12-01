<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Component\Channel\Model\ChannelInterface;

/**
 * Whether readers see an article. The same rule as `ArticleRepositoryInterface::createVisibleQueryBuilder()`,
 * for an article already loaded.
 */
interface ArticleVisibilityCheckerInterface
{
    /** Published, with its publication date passed, in the channel and written in the locale. */
    public function isVisible(ArticleInterface $article, ChannelInterface $channel, string $localeCode): bool;

    /** Published, but with a publication date still to come. */
    public function isScheduled(ArticleInterface $article): bool;
}
