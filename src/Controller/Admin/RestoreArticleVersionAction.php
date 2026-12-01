<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Admin;

use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Odiseo\SyliusBlogPlugin\History\ArticleVersionRestorer;
use Odiseo\SyliusBlogPlugin\Repository\ArticleVersionRepositoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Brings an article back to a version and saves it, which keeps what it had as a new version.
 * Nothing is saved when the result is not valid, such as a slug another article took since.
 */
final class RestoreArticleVersionAction
{
    /** @param ArticleVersionRepositoryInterface<ArticleVersionInterface> $versionRepository */
    public function __construct(
        private readonly ArticleVersionRepositoryInterface $versionRepository,
        private readonly ArticleVersionRestorer $restorer,
        private readonly ObjectManager $manager,
        private readonly ValidatorInterface $validator,
        private readonly RouterInterface $router,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $id = $request->attributes->getString('id');
        $articleId = $request->attributes->getString('articleId');

        if (null !== $this->csrfTokenManager && !$this->csrfTokenManager->isTokenValid(
            new CsrfToken('odiseo_blog_restore_version_' . $id, $request->request->getString('_csrf_token')),
        )) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Invalid CSRF token.');
        }

        $version = $this->versionRepository->findOneByArticle($id, $articleId);
        $article = $version?->getArticle();
        if (null === $version || null === $article) {
            throw new NotFoundHttpException();
        }

        $history = $this->router->generate('odiseo_blog_admin_article_version_index', ['articleId' => $articleId]);

        if ($this->versionRepository->findLatest($article)?->getId() === $version->getId()) {
            $this->flash($request, 'info', 'odiseo_blog.article_version.already_current');

            return new RedirectResponse($history);
        }

        $missing = $this->restorer->restore($version);

        $violations = $this->validator->validate($article, null, ['odiseo_blog']);
        if (0 < count($violations)) {
            $this->flash($request, 'error', 'odiseo_blog.article_version.restore_error', [
                '%reason%' => (string) $violations->get(0)->getMessage(),
            ]);

            return new RedirectResponse($history);
        }

        $this->manager->flush();

        $this->flash($request, 'success', 'odiseo_blog.article_version.restore');
        if ([] !== $missing) {
            $this->flash($request, 'warning', 'odiseo_blog.article_version.restore_missing', [
                '%codes%' => implode(', ', $missing),
            ]);
        }

        return new RedirectResponse($this->router->generate('odiseo_blog_admin_article_update', ['id' => $articleId]));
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
