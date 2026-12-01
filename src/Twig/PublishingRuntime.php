<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleVisibilityCheckerInterface;
use Twig\Extension\RuntimeExtensionInterface;

final class PublishingRuntime implements RuntimeExtensionInterface
{
    public function __construct(private readonly ArticleVisibilityCheckerInterface $visibilityChecker)
    {
    }

    public function isScheduled(ArticleInterface $article): bool
    {
        return $this->visibilityChecker->isScheduled($article);
    }
}
