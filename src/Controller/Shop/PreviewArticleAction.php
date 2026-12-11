<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Shop;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Preview\PreviewLinks;
use Odiseo\SyliusBlogPlugin\Preview\PreviewTargets;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleVisibilityCheckerInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\BlogContext;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/** The page of an article readers do not see yet, for whoever has a signed link. */
final class PreviewArticleAction
{
    /** @param ArticleRepositoryInterface<ArticleInterface> $articleRepository */
    public function __construct(
        private readonly BlogContext $context,
        private readonly PreviewLinks $links,
        private readonly PreviewTargets $targets,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ArticleVisibilityCheckerInterface $visibilityChecker,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(Request $request, string $code): Response
    {
        $configuration = $this->context->getConfiguration();

        $expiresAt = $this->links->getExpiration($request);
        if (null === $expiresAt) {
            throw new NotFoundHttpException('The link was not signed here.');
        }
        if ($expiresAt <= $this->context->getNow()) {
            return $this->private(new Response(
                $this->twig->render('@OdiseoSyliusBlogPlugin/shop/article/preview_expired.html.twig'),
                Response::HTTP_GONE,
            ));
        }

        $channel = $this->context->getChannel();
        $localeCode = $this->context->getLocaleCode();
        $article = $this->articleRepository->findOneBy(['code' => $code]);
        if (!$article instanceof ArticleInterface || null === $this->targets->find($article, (string) $channel->getCode(), $localeCode)) {
            throw new NotFoundHttpException(sprintf('There is no article "%s" to preview here.', $code));
        }

        if ($this->visibilityChecker->isVisible($article, $channel, $localeCode)) {
            return $this->private(new RedirectResponse($this->urlGenerator->generate('odiseo_blog_shop_article_show', [
                '_locale' => $localeCode,
                'slug' => $article->getTranslation($localeCode)->getSlug(),
            ])));
        }

        return $this->private(new Response($this->twig->render('@OdiseoSyliusBlogPlugin/shop/article/show.html.twig', [
            'article' => $article,
            'blog' => $configuration,
            'preview' => ['expires_at' => $expiresAt],
        ])));
    }

    /** Keeps the page out of search engines and caches, and its link from the sites it links to. */
    private function private(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }
}
