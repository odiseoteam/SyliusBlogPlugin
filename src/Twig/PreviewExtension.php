<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class PreviewExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_blog_article_preview_targets', [PreviewRuntime::class, 'getTargets']),
            new TwigFunction('odiseo_blog_preview_share_days', [PreviewRuntime::class, 'getShareDays']),
        ];
    }
}
