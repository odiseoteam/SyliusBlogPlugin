<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Shop;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** The same page of the blog in another language. */
final class AlternateUrlResolver
{
    /**
     * @param ArticleRepositoryInterface<ArticleInterface> $articleRepository
     * @param class-string<ArticleCategoryInterface> $categoryClass
     * @param class-string<ArticleTagInterface> $tagClass
     */
    public function __construct(
        private readonly BlogContext $context,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly EntityManagerInterface $manager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $categoryClass,
        private readonly string $tagClass,
    ) {
    }

    /**
     * Null when the page is not one of the blog or is not written in the language.
     *
     * @param array<string, mixed> $parameters Of the route, in `$fromLocale`.
     */
    public function resolve(string $route, array $parameters, string $fromLocale, string $toLocale, int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): ?string
    {
        $slug = $parameters['slug'] ?? null;

        switch ($route) {
            case 'odiseo_blog_shop_article_index':
            case 'odiseo_blog_shop_author_show':
            case 'odiseo_blog_shop_archive':
                break;
            case 'odiseo_blog_shop_article_show':
            case 'odiseo_blog_shop_category_show':
            case 'odiseo_blog_shop_tag_show':
                $parameters['slug'] = is_string($slug) ? $this->translateSlug($route, $slug, $fromLocale, $toLocale) : null;
                if (null === $parameters['slug']) {
                    return null;
                }

                break;
            default:
                return null;
        }

        // A store can keep the language out of its addresses.
        if (isset($parameters['_locale'])) {
            $parameters['_locale'] = $toLocale;
        }

        return $this->urlGenerator->generate($route, $parameters, $referenceType);
    }

    /** Read from the database: the resources a page loads only have their translation in its language. */
    private function translateSlug(string $route, string $slug, string $fromLocale, string $toLocale): ?string
    {
        if ('odiseo_blog_shop_article_show' === $route) {
            $queryBuilder = $this->articleRepository->createVisibleQueryBuilder($this->context->getChannel(), $fromLocale, $this->context->getNow());
        } else {
            $queryBuilder = $this->manager->createQueryBuilder()
                ->from('odiseo_blog_shop_category_show' === $route ? $this->categoryClass : $this->tagClass, 'o')
                ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :localeCode')
                ->setParameter('localeCode', $fromLocale)
            ;
        }

        $slugs = $queryBuilder
            ->select('target.slug')
            ->innerJoin('o.translations', 'target', 'WITH', 'target.locale = :toLocale')
            ->andWhere('translation.slug = :slug')
            ->setParameter('toLocale', $toLocale)
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getSingleColumnResult()
        ;

        return is_string($slugs[0] ?? null) ? $slugs[0] : null;
    }
}
