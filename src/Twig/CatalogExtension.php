<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig;

use Odiseo\SyliusBlogPlugin\Content\Product\CatalogAvailability;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class CatalogExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_blog_unavailable_catalog', [CatalogAvailability::class, 'unavailable']),
        ];
    }
}
