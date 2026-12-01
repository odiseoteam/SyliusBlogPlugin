<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Admin;

use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleDuplicator;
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

/** Saves a copy of an article as a draft and opens it. */
final class DuplicateArticleAction
{
    /** @param ArticleRepositoryInterface<ArticleInterface> $articleRepository */
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ArticleDuplicator $duplicator,
        private readonly ObjectManager $manager,
        private readonly RouterInterface $router,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $id = $request->attributes->getString('id');

        if (null !== $this->csrfTokenManager && !$this->csrfTokenManager->isTokenValid(
            new CsrfToken('odiseo_blog_duplicate_article_' . $id, $request->request->getString('_csrf_token')),
        )) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Invalid CSRF token.');
        }

        $article = $this->articleRepository->find($id);
        if (!$article instanceof ArticleInterface) {
            throw new NotFoundHttpException();
        }

        $copy = $this->duplicator->duplicate($article);
        $this->manager->persist($copy);
        $this->manager->flush();

        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('success', 'odiseo_blog.article.duplicate');
        }

        return new RedirectResponse($this->router->generate('odiseo_blog_admin_article_update', ['id' => $copy->getId()]));
    }
}
