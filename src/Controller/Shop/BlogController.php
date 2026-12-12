<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Shop;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryTranslationInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleSlugRedirectInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleVisibilityCheckerInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Odiseo\SyliusBlogPlugin\Shop\ArticleSearchInterface;
use Odiseo\SyliusBlogPlugin\Shop\BlogContext;
use Odiseo\SyliusBlogPlugin\Shop\BlogSidebar;
use Pagerfanta\Exception\OutOfRangeCurrentPageException;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * The pages of the blog in the shop. Each one draws its own template; nothing in the request picks one.
 * They are all a 404 where the blog is off.
 */
final class BlogController
{
    /**
     * @param ArticleRepositoryInterface<ArticleInterface> $articleRepository
     * @param RepositoryInterface<ArticleSlugRedirectInterface> $redirectRepository
     * @param class-string<ArticleCategoryInterface> $categoryClass
     * @param class-string<ArticleTagInterface> $tagClass
     * @param class-string<AuthorInterface> $authorClass
     */
    public function __construct(
        private readonly BlogContext $context,
        private readonly ArticleListing $listing,
        private readonly BlogSidebar $sidebar,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly EntityManagerInterface $manager,
        private readonly Environment $twig,
        private readonly RepositoryInterface $redirectRepository,
        private readonly ArticleVisibilityCheckerInterface $visibilityChecker,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $categoryClass,
        private readonly string $tagClass,
        private readonly string $authorClass,
        private readonly int $featuredArticles,
    ) {
    }

    public function indexAction(Request $request): Response
    {
        $this->context->getConfiguration();

        $phrase = trim($request->query->getString('q'));
        if ('' === $phrase) {
            // Shown above the list on the first page, so no page lists them.
            $featured = $this->listing->featured($this->featuredArticles);

            return $this->listing($request, 'index', $this->listing->allBut($featured), [
                'featured' => $request->query->getInt('page', 1) > 1 ? [] : $featured,
            ]);
        }

        if (mb_strlen($phrase) < ArticleSearchInterface::MIN_LENGTH) {
            return $this->listing($request, 'search', null, ['phrase' => $phrase, 'too_short' => true]);
        }

        return $this->listing($request, 'search', $this->listing->matching($phrase), ['phrase' => $phrase]);
    }

    public function showAction(Request $request, string $slug): Response
    {
        $configuration = $this->context->getConfiguration();
        $article = $this->articleRepository->findOneVisibleBySlug($slug, $this->context->getChannel(), $this->context->getLocaleCode(), $this->context->getNow());
        if (null === $article) {
            return $this->redirectOldSlug($request, $slug);
        }

        return new Response($this->twig->render('@OdiseoSyliusBlogPlugin/shop/article/show.html.twig', [
            'article' => $article,
            'blog' => $configuration,
        ]));
    }

    public function categoryAction(Request $request, string $slug): Response
    {
        $this->context->getConfiguration();
        $category = $this->findTranslated($this->categoryClass, $slug);

        // The parents written in the locale, for the breadcrumbs.
        $ancestors = [];
        for ($parent = $category->getParent(); null !== $parent; $parent = $parent->getParent()) {
            $translation = $parent->getTranslations()->get($this->context->getLocaleCode());
            if ($translation instanceof ArticleCategoryTranslationInterface && null !== $translation->getSlug()) {
                array_unshift($ancestors, ['name' => (string) $translation->getName(), 'slug' => $translation->getSlug()]);
            }
        }

        return $this->listing($request, 'category', $this->listing->inCategory($category), ['category' => $category, 'ancestors' => $ancestors]);
    }

    public function tagAction(Request $request, string $slug): Response
    {
        $this->context->getConfiguration();
        $tag = $this->findTranslated($this->tagClass, $slug);

        return $this->listing($request, 'tag', $this->listing->taggedWith($tag), ['tag' => $tag]);
    }

    public function authorAction(Request $request, string $slug): Response
    {
        $this->context->getConfiguration();
        $author = $this->manager->getRepository($this->authorClass)->findOneBy(['slug' => $slug, 'enabled' => true]);
        if (!$author instanceof AuthorInterface) {
            throw new NotFoundHttpException(sprintf('There is no author "%s".', $slug));
        }

        return $this->listing($request, 'author', $this->listing->signedBy($author), ['author' => $author]);
    }

    public function archiveAction(Request $request, int $year, int $month): Response
    {
        $this->context->getConfiguration();
        if ($month < 1 || $month > 12) {
            throw new NotFoundHttpException('There is no such month.');
        }

        $start = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));

        return $this->listing($request, 'archive', $this->listing->publishedIn($start), ['month' => $start]);
    }

    /** To the article that had the slug before. */
    private function redirectOldSlug(Request $request, string $slug): Response
    {
        $localeCode = $this->context->getLocaleCode();
        $article = $this->redirectRepository->findOneBy(['locale' => $localeCode, 'slug' => $slug])?->getArticle();
        if (null === $article || !$this->visibilityChecker->isVisible($article, $this->context->getChannel(), $localeCode)) {
            throw new NotFoundHttpException(sprintf('There is no article "%s" here.', $slug));
        }

        $parameters = $request->query->all();
        unset($parameters['_locale']);
        $parameters['slug'] = $article->getTranslation($localeCode)->getSlug();
        $response = new RedirectResponse($this->urlGenerator->generate('odiseo_blog_shop_article_show', $parameters), Response::HTTP_MOVED_PERMANENTLY);
        // Browsers keep these forever, and the slug can be used again.
        $response->setMaxAge(3600);

        return $response;
    }

    /**
     * A page of articles. `$queryBuilder` is null when there is nothing to look for, as a search too short.
     *
     * @param array<string, mixed> $context
     */
    private function listing(Request $request, string $page, ?QueryBuilder $queryBuilder, array $context = []): Response
    {
        try {
            $articles = null === $queryBuilder ? null : $this->listing->paginate($queryBuilder, $request->query->getInt('page', 1));
            // Out of range pages are known once counted.
            $articles?->getCurrentPageResults();
        } catch (OutOfRangeCurrentPageException) {
            throw new NotFoundHttpException('There is no such page.');
        }

        return new Response($this->twig->render('@OdiseoSyliusBlogPlugin/shop/listing.html.twig', $context + [
            'page' => $page,
            'articles' => $articles,
            'blog' => $this->context->getConfiguration(),
            'sidebar' => $this->sidebar,
        ]));
    }

    /**
     * A category or a tag by its slug in the current locale.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function findTranslated(string $class, string $slug): object
    {
        $resource = $this->manager->createQueryBuilder()
            ->select('o')
            ->from($class, 'o')
            ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :localeCode AND translation.slug = :slug')
            ->setParameter('localeCode', $this->context->getLocaleCode())
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult()
        ;
        if (!$resource instanceof $class) {
            throw new NotFoundHttpException(sprintf('There is nothing called "%s" here.', $slug));
        }

        return $resource;
    }
}
