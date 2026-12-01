<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Controller;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

/** A minimal article page of the shop, to see the content drawn until the blog has its own pages. */
final class ArticlePageController
{
    /** @param ArticleRepositoryInterface<ArticleInterface> $articleRepository */
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ChannelContextInterface $channelContext,
        private readonly ClockInterface $clock,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(Request $request, string $slug): Response
    {
        $article = $this->articleRepository->findOneVisibleBySlug($slug, $this->channelContext->getChannel(), $request->getLocale(), $this->clock->now());
        if (null === $article) {
            throw new NotFoundHttpException();
        }

        return new Response($this->twig->render('@BlogTestApplication/article/show.html.twig', ['article' => $article]));
    }
}
