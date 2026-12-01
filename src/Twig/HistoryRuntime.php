<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Twig;

use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleVersionRepositoryInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * A `name` of null means it was deleted.
 *
 * @phpstan-type Named array{code: string, name: string|null}
 */
final class HistoryRuntime implements RuntimeExtensionInterface
{
    /** @var array<int, int|null> The id of the latest version of each article. */
    private array $latest = [];

    /**
     * @param ArticleVersionRepositoryInterface<ArticleVersionInterface> $versionRepository
     * @param RepositoryInterface<ArticleCategoryInterface> $categoryRepository
     * @param RepositoryInterface<ArticleTagInterface> $tagRepository
     * @param RepositoryInterface<AuthorInterface> $authorRepository
     */
    public function __construct(
        private readonly ArticleVersionRepositoryInterface $versionRepository,
        private readonly RepositoryInterface $categoryRepository,
        private readonly RepositoryInterface $tagRepository,
        private readonly RepositoryInterface $authorRepository,
    ) {
    }

    /** Whether it is what the article holds now. */
    public function isCurrent(ArticleVersionInterface $version): bool
    {
        $article = $version->getArticle();
        if (null === $article) {
            return false;
        }

        $articleId = (int) $article->getId();
        if (!array_key_exists($articleId, $this->latest)) {
            $this->latest[$articleId] = $this->versionRepository->findLatest($article)?->getId();
        }

        return $this->latest[$articleId] === $version->getId();
    }

    public function previous(ArticleVersionInterface $version): ?ArticleVersionInterface
    {
        return $this->versionRepository->findPrevious($version);
    }

    public function next(ArticleVersionInterface $version): ?ArticleVersionInterface
    {
        return $this->versionRepository->findNext($version);
    }

    /**
     * The changes grouped by language; the fields of the article come first, under an empty key.
     *
     * @return array<string, list<string>>
     */
    public function changes(ArticleVersionInterface $version): array
    {
        $groups = [];
        foreach ($version->getChanges() as $change) {
            [$locale, $field] = str_contains($change, '.') ? explode('.', $change, 2) : ['', $change];
            $groups[$locale][] = $field;
        }

        return $groups;
    }

    /**
     * The names of the categories, tags and authors of the version, as they are called now.
     *
     * @return array{mainCategory: Named|null, categories: list<Named>, tags: list<Named>, authors: list<Named>}
     */
    public function taxonomy(ArticleVersionInterface $version): array
    {
        $snapshot = $version->getSnapshot();
        $mainCategory = $snapshot['mainCategory'];

        return [
            'mainCategory' => null === $mainCategory ? null : $this->named($this->categoryRepository, [$mainCategory])[0],
            'categories' => $this->named($this->categoryRepository, $snapshot['categories']),
            'tags' => $this->named($this->tagRepository, $snapshot['tags']),
            'authors' => $this->named($this->authorRepository, $snapshot['authors']),
        ];
    }

    /**
     * @param RepositoryInterface<ArticleCategoryInterface>|RepositoryInterface<ArticleTagInterface>|RepositoryInterface<AuthorInterface> $repository
     * @param list<string> $codes
     *
     * @return list<Named>
     */
    private function named(RepositoryInterface $repository, array $codes): array
    {
        return array_map(static function (string $code) use ($repository): array {
            /** @var ArticleCategoryInterface|ArticleTagInterface|AuthorInterface|null $resource */
            $resource = $repository->findOneBy(['code' => $code]);

            return ['code' => $code, 'name' => null === $resource ? null : ($resource->getName() ?? $code)];
        }, $codes);
    }
}
