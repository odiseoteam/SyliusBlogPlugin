<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class HistoryExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_blog_version_is_current', [HistoryRuntime::class, 'isCurrent']),
            new TwigFunction('odiseo_blog_version_previous', [HistoryRuntime::class, 'previous']),
            new TwigFunction('odiseo_blog_version_next', [HistoryRuntime::class, 'next']),
            new TwigFunction('odiseo_blog_version_changes', [HistoryRuntime::class, 'changes']),
            new TwigFunction('odiseo_blog_version_taxonomy', [HistoryRuntime::class, 'taxonomy']),
        ];
    }
}
