<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\History;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslationInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Sylius\Resource\Model\CodeAwareInterface;

/**
 * Takes what a version keeps of an article. The state, the publication date, the channels and the
 * featured image are left out: restoring a version must not publish, hide or break an article.
 *
 * @phpstan-import-type Snapshot from ArticleVersionInterface
 */
final class ArticleSnapshotter
{
    /** The fields of each translation, in the order the history shows them. */
    public const TRANSLATION_FIELDS = ['title', 'slug', 'excerpt', 'content', 'metaTitle', 'metaDescription', 'imageAlt'];

    /** The fields of the article, in the order the history shows them. */
    public const ARTICLE_FIELDS = ['featured', 'commentsEnabled', 'mainCategory', 'categories', 'tags', 'authors'];

    /** @return Snapshot */
    public function snapshot(ArticleInterface $article): array
    {
        $translations = [];
        /** @var ArticleTranslationInterface $translation */
        foreach ($article->getTranslations() as $translation) {
            $locale = $translation->getLocale();
            if (null === $locale) {
                continue;
            }

            $translations[$locale] = [
                'title' => $translation->getTitle(),
                'slug' => $translation->getSlug(),
                'excerpt' => $translation->getExcerpt(),
                'content' => $translation->getContent(),
                'metaTitle' => $translation->getMetaTitle(),
                'metaDescription' => $translation->getMetaDescription(),
                'imageAlt' => $translation->getImageAlt(),
            ];
        }
        ksort($translations);

        $categories = $this->codes($article->getCategories()->toArray());
        $tags = $this->codes($article->getTags()->toArray());
        sort($categories);
        sort($tags);

        return [
            'featured' => $article->isFeatured(),
            'commentsEnabled' => $article->isCommentsEnabled(),
            'mainCategory' => $article->getMainCategory()?->getCode(),
            'categories' => $categories,
            'tags' => $tags,
            // The order of the bylines matters.
            'authors' => $this->codes($article->getAuthors()),
            'translations' => $translations,
        ];
    }

    /** @param Snapshot $snapshot */
    public function hash(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, \JSON_THROW_ON_ERROR));
    }

    /**
     * What changed from one snapshot to the next: `featured`, `tags` or `<locale>.<field>`.
     * A language added or taken out shows as the fields it had.
     *
     * @param Snapshot|null $previous
     * @param Snapshot $current
     *
     * @return list<string>
     */
    public function changes(?array $previous, array $current): array
    {
        if (null === $previous) {
            return [];
        }

        $changes = [];
        foreach (self::ARTICLE_FIELDS as $field) {
            if ($previous[$field] !== $current[$field]) {
                $changes[] = $field;
            }
        }

        $locales = array_unique([...array_keys($previous['translations']), ...array_keys($current['translations'])]);
        sort($locales);
        foreach ($locales as $locale) {
            foreach (self::TRANSLATION_FIELDS as $field) {
                if (($previous['translations'][$locale][$field] ?? null) !== ($current['translations'][$locale][$field] ?? null)) {
                    $changes[] = $locale . '.' . $field;
                }
            }
        }

        return $changes;
    }

    /**
     * @param array<array-key, CodeAwareInterface> $resources
     *
     * @return list<string>
     */
    private function codes(array $resources): array
    {
        $codes = [];
        foreach ($resources as $resource) {
            $code = $resource->getCode();
            if (null !== $code) {
                $codes[] = $code;
            }
        }

        return $codes;
    }
}
