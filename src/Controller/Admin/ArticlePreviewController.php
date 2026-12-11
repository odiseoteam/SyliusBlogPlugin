<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Admin;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Preview\PreviewLinks;
use Odiseo\SyliusBlogPlugin\Preview\PreviewTargets;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Signs the links to the preview of an article, when they are asked for. */
final class ArticlePreviewController
{
    private const OWN_PREVIEW_LASTS = '+1 hour';

    /**
     * @param ArticleRepositoryInterface<ArticleInterface> $articleRepository
     * @param list<int> $shareDays
     */
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly PreviewTargets $targets,
        private readonly PreviewLinks $links,
        private readonly ClockInterface $clock,
        private readonly array $shareDays,
    ) {
    }

    /** Takes the administrator to the preview. */
    public function showAction(int $id, string $channelCode, string $localeCode): Response
    {
        return new RedirectResponse($this->link($id, $channelCode, $localeCode, $this->clock->now()->modify(self::OWN_PREVIEW_LASTS)));
    }

    /** A link to share, with when it expires. */
    public function linkAction(Request $request, int $id, string $channelCode, string $localeCode): Response
    {
        $days = $request->query->getInt('days');
        if (!in_array($days, $this->shareDays, true)) {
            throw new BadRequestHttpException('A link cannot last that long.');
        }

        $expiresAt = $this->clock->now()->modify(sprintf('+%d days', $days));

        return new JsonResponse([
            'url' => $this->link($id, $channelCode, $localeCode, $expiresAt),
            'expiresAt' => $expiresAt->format(\DateTimeInterface::ATOM),
        ]);
    }

    private function link(int $id, string $channelCode, string $localeCode, \DateTimeInterface $expiresAt): string
    {
        $article = $this->articleRepository->find($id);
        $channel = $article instanceof ArticleInterface ? $this->targets->find($article, $channelCode, $localeCode) : null;
        if (!$article instanceof ArticleInterface || null === $channel) {
            throw new NotFoundHttpException('There is nothing to preview.');
        }

        return $this->links->generate($article, $channel, $localeCode, $expiresAt);
    }
}
