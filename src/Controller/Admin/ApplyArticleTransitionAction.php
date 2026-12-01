<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Admin;

use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleTransitionApplier;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleTransitions;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleVisibilityCheckerInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** Publishes, unpublishes, archives or restores an article, and goes back to where it was done. */
final class ApplyArticleTransitionAction
{
    /** @param ArticleRepositoryInterface<ArticleInterface> $articleRepository */
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ArticleTransitionApplier $applier,
        private readonly ArticleVisibilityCheckerInterface $visibilityChecker,
        private readonly ObjectManager $manager,
        private readonly RouterInterface $router,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $id = $request->attributes->getString('id');
        $transition = $request->attributes->getString('transition');

        // The token of Sylius' `apply_transition` grid action.
        if (null !== $this->csrfTokenManager && !$this->csrfTokenManager->isTokenValid(new CsrfToken($id, $request->request->getString('_csrf_token')))) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Invalid CSRF token.');
        }

        $article = $this->articleRepository->find($id);
        if (!$article instanceof ArticleInterface || !in_array($transition, ArticleTransitions::TRANSITIONS, true)) {
            throw new NotFoundHttpException();
        }

        $response = $this->back($request, $article);
        if (!$this->applier->can($article, $transition)) {
            $this->flash($request, 'error', 'odiseo_blog.article.transition_not_allowed');

            return $response;
        }

        $error = $this->applier->apply($article, $transition);
        if (null !== $error) {
            $this->flash($request, 'error', 'odiseo_blog.article.transition_error', ['%reason%' => $error]);

            return $response;
        }

        $this->manager->flush();

        $scheduled = ArticleTransitions::TRANSITION_PUBLISH === $transition && $this->visibilityChecker->isScheduled($article);
        $this->flash($request, 'success', 'odiseo_blog.article.' . ($scheduled ? 'schedule' : $transition), [
            '%date%' => (string) $article->getPublishedAt()?->format('Y-m-d H:i'),
        ]);

        return $response;
    }

    /** Back to the page the action was taken from, the list or the article. */
    private function back(Request $request, ArticleInterface $article): RedirectResponse
    {
        $list = $this->router->generate('odiseo_blog_admin_article_index');
        $referer = (string) $request->headers->get('referer');

        return new RedirectResponse(str_contains($referer, $list . '?') || str_ends_with($referer, $list)
            ? $referer
            : $this->router->generate('odiseo_blog_admin_article_update', ['id' => $article->getId()]));
    }

    /** @param array<string, string> $parameters */
    private function flash(Request $request, string $type, string $message, array $parameters = []): void
    {
        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, ['message' => $message, 'parameters' => $parameters]);
        }
    }
}
