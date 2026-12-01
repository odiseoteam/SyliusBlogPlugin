<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\History;

use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslationInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Puts what a version kept back in its article, without saving it. Categories, tags and authors
 * deleted since then are left out and returned, so the admin can be told.
 */
final class ArticleVersionRestorer
{
    /**
     * @param FactoryInterface<ArticleTranslationInterface> $translationFactory
     * @param RepositoryInterface<ArticleCategoryInterface> $categoryRepository
     * @param RepositoryInterface<ArticleTagInterface> $tagRepository
     * @param RepositoryInterface<AuthorInterface> $authorRepository
     */
    public function __construct(
        private readonly FactoryInterface $translationFactory,
        private readonly RepositoryInterface $categoryRepository,
        private readonly RepositoryInterface $tagRepository,
        private readonly RepositoryInterface $authorRepository,
    ) {
    }

    /** @return list<string> The codes of what no longer exists. */
    public function restore(ArticleVersionInterface $version): array
    {
        $article = $version->getArticle();
        if (null === $article) {
            throw new \InvalidArgumentException('The version belongs to no article.');
        }

        $snapshot = $version->getSnapshot();
        $missing = [];

        $article->setFeatured($snapshot['featured']);
        $article->setCommentsEnabled($snapshot['commentsEnabled']);

        $mainCategory = null === $snapshot['mainCategory'] ? null : $this->categoryRepository->findOneBy(['code' => $snapshot['mainCategory']]);
        if (null !== $snapshot['mainCategory'] && null === $mainCategory) {
            $missing[] = $snapshot['mainCategory'];
        }
        $article->setMainCategory($mainCategory);

        $categories = $this->find($this->categoryRepository, $snapshot['categories'], $missing);
        foreach ($article->getCategories()->toArray() as $category) {
            if (!in_array($category, $categories, true)) {
                $article->removeCategory($category);
            }
        }
        foreach ($categories as $category) {
            $article->addCategory($category);
        }

        $tags = $this->find($this->tagRepository, $snapshot['tags'], $missing);
        foreach ($article->getTags()->toArray() as $tag) {
            if (!in_array($tag, $tags, true)) {
                $article->removeTag($tag);
            }
        }
        foreach ($tags as $tag) {
            $article->addTag($tag);
        }

        $article->setAuthors($this->find($this->authorRepository, $snapshot['authors'], $missing));

        $this->restoreTranslations($article, $snapshot['translations']);

        return array_values(array_unique($missing));
    }

    /** @param array<string, array<string, string|null>> $translations */
    private function restoreTranslations(ArticleInterface $article, array $translations): void
    {
        /** @var ArticleTranslationInterface $translation */
        foreach ($article->getTranslations()->toArray() as $translation) {
            if (!array_key_exists((string) $translation->getLocale(), $translations)) {
                $article->removeTranslation($translation);
            }
        }

        foreach ($translations as $locale => $fields) {
            /** @var ArticleTranslationInterface|null $translation */
            $translation = $article->getTranslations()->get($locale);
            if (null === $translation) {
                $translation = $this->translationFactory->createNew();
                $translation->setLocale($locale);
                $article->addTranslation($translation);
            }

            $translation->setTitle($fields['title'] ?? null);
            $translation->setSlug($fields['slug'] ?? null);
            $translation->setExcerpt($fields['excerpt'] ?? null);
            $translation->setContent($fields['content'] ?? null);
            $translation->setMetaTitle($fields['metaTitle'] ?? null);
            $translation->setMetaDescription($fields['metaDescription'] ?? null);
            $translation->setImageAlt($fields['imageAlt'] ?? null);
        }
    }

    /**
     * @template T of \Sylius\Resource\Model\ResourceInterface
     *
     * @param RepositoryInterface<T> $repository
     * @param list<string> $codes
     * @param list<string> $missing
     *
     * @return list<T> In the order of the codes.
     */
    private function find(RepositoryInterface $repository, array $codes, array &$missing): array
    {
        $found = [];
        foreach ($codes as $code) {
            $resource = $repository->findOneBy(['code' => $code]);
            if (null === $resource) {
                $missing[] = $code;

                continue;
            }

            $found[] = $resource;
        }

        return $found;
    }
}
