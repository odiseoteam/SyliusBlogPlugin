<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Admin;

use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleTransitionApplier;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleTransitions;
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
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Publishes or archives the checked articles. Those already there are left alone; those it can't change,
 * such as one without a channel, are skipped and listed with the reason.
 */
final class BulkApplyArticleTransitionAction
{
    public const TRANSITIONS = [ArticleTransitions::TRANSITION_PUBLISH, ArticleTransitions::TRANSITION_ARCHIVE];

    /** @param ArticleRepositoryInterface<ArticleInterface> $articleRepository */
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ArticleTransitionApplier $applier,
        private readonly ObjectManager $manager,
        private readonly RouterInterface $router,
        private readonly TranslatorInterface $translator,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $transition = $request->attributes->getString('transition');
        if (!in_array($transition, self::TRANSITIONS, true)) {
            throw new NotFoundHttpException();
        }

        if (null !== $this->csrfTokenManager && !$this->csrfTokenManager->isTokenValid(
            new CsrfToken('odiseo_blog_article_bulk_' . $transition, $request->request->getString('_csrf_token')),
        )) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Invalid CSRF token.');
        }

        /** @var list<string> $ids */
        $ids = $request->request->all('ids');
        $target = ArticleTransitions::TRANSITION_PUBLISH === $transition ? ArticleInterface::STATE_PUBLISHED : ArticleInterface::STATE_ARCHIVED;
        $applied = 0;
        $skipped = [];
        foreach ([] === $ids ? [] : $this->articleRepository->findBy(['id' => $ids]) as $article) {
            // Those already there are left as they are.
            if ($target === $article->getState()) {
                continue;
            }

            $reason = $this->applier->can($article, $transition)
                ? $this->applier->apply($article, $transition)
                : $this->translator->trans('odiseo_blog.article.transition_not_allowed', [], 'flashes');
            if (null === $reason) {
                ++$applied;

                continue;
            }

            $skipped[] = sprintf('%s: %s', (string) ($article->getTitle() ?? $article->getCode()), $reason);
        }

        $this->manager->flush();

        if (0 < $applied) {
            $this->flash($request, 'success', 'odiseo_blog.article.bulk_' . $transition, ['%count%' => (string) $applied]);
        }
        if ([] !== $skipped) {
            $this->flash($request, 'warning', 'odiseo_blog.article.bulk_skipped', ['%articles%' => implode(' ', $skipped)]);
        }

        return new RedirectResponse((string) ($request->headers->get('referer') ?: $this->router->generate('odiseo_blog_admin_article_index')));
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
