<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Preview\PreviewTargets;
use Sylius\Component\Core\Model\ChannelInterface;
use Twig\Extension\RuntimeExtensionInterface;

final class PreviewRuntime implements RuntimeExtensionInterface
{
    /** @param list<int> $shareDays */
    public function __construct(
        private readonly PreviewTargets $targets,
        private readonly array $shareDays,
        private readonly int $defaultShareDays,
    ) {
    }

    /** @return list<array{channel: ChannelInterface, locale: string}> */
    public function getTargets(ArticleInterface $article): array
    {
        return $this->targets->of($article);
    }

    /** @return array{options: list<int>, default: int} */
    public function getShareDays(): array
    {
        return ['options' => $this->shareDays, 'default' => $this->defaultShareDays];
    }
}
