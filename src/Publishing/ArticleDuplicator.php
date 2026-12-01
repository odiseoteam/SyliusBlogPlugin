<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

use League\Flysystem\FilesystemOperator;
use Odiseo\SyliusBlogPlugin\Entity\ArticleImageInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslationInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Sylius\Component\Core\Uploader\ImageUploaderInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Copies an article as a draft without a publication date. The code and the slugs get a `-copy` suffix
 * (`-copy-2` and on when taken), and the featured image a file of its own. The history and the comments
 * are not copied. The copy is not saved.
 */
final class ArticleDuplicator
{
    /**
     * @param FactoryInterface<ArticleInterface> $articleFactory
     * @param FactoryInterface<ArticleTranslationInterface> $translationFactory
     * @param FactoryInterface<ArticleImageInterface> $imageFactory
     * @param ArticleRepositoryInterface<ArticleInterface> $articleRepository
     * @param RepositoryInterface<ArticleTranslationInterface> $translationRepository
     */
    public function __construct(
        private readonly FactoryInterface $articleFactory,
        private readonly FactoryInterface $translationFactory,
        private readonly FactoryInterface $imageFactory,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly RepositoryInterface $translationRepository,
        private readonly FilesystemOperator $storage,
        private readonly ImageUploaderInterface $imageUploader,
    ) {
    }

    public function duplicate(ArticleInterface $article): ArticleInterface
    {
        $copy = $this->articleFactory->createNew();
        $copy->setCode($this->free(
            (string) $article->getCode(),
            fn (string $code): bool => null !== $this->articleRepository->findOneBy(['code' => $code]),
        ));
        $copy->setFeatured($article->isFeatured());
        $copy->setCommentsEnabled($article->isCommentsEnabled());
        $copy->setMainCategory($article->getMainCategory());
        foreach ($article->getChannels() as $channel) {
            $copy->addChannel($channel);
        }
        foreach ($article->getCategories() as $category) {
            $copy->addCategory($category);
        }
        foreach ($article->getTags() as $tag) {
            $copy->addTag($tag);
        }
        $copy->setAuthors($article->getAuthors());

        /** @var ArticleTranslationInterface $translation */
        foreach ($article->getTranslations() as $translation) {
            $copy->addTranslation($this->copyTranslation($translation));
        }

        $image = $article->getImage();
        if (null !== $image?->getPath()) {
            $copy->setImage($this->copyImage((string) $image->getPath()));
        }

        return $copy;
    }

    private function copyTranslation(ArticleTranslationInterface $translation): ArticleTranslationInterface
    {
        $locale = (string) $translation->getLocale();

        $copy = $this->translationFactory->createNew();
        $copy->setLocale($locale);
        $copy->setTitle($translation->getTitle());
        $copy->setSlug(null === $translation->getSlug() ? null : $this->free(
            $translation->getSlug(),
            fn (string $slug): bool => null !== $this->translationRepository->findOneBy(['locale' => $locale, 'slug' => $slug]),
        ));
        $copy->setExcerpt($translation->getExcerpt());
        $copy->setContent($translation->getContent());
        $copy->setMetaTitle($translation->getMetaTitle());
        $copy->setMetaDescription($translation->getMetaDescription());
        $copy->setImageAlt($translation->getImageAlt());

        return $copy;
    }

    /** Uploads a copy of the file, so removing the image of one article leaves the other's. */
    private function copyImage(string $path): ?ArticleImageInterface
    {
        if (!$this->storage->fileExists($path)) {
            return null;
        }

        $file = tempnam(sys_get_temp_dir(), 'odiseo_blog_');
        if (false === $file) {
            return null;
        }

        try {
            file_put_contents($file, $this->storage->read($path));

            $image = $this->imageFactory->createNew();
            $image->setFile(new File($file));
            $this->imageUploader->upload($image);
            $image->setFile(null);

            return $image;
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    /** `$value-copy`, or `$value-copy-2` and on, the first one `$taken` says is free. */
    private function free(string $value, callable $taken): string
    {
        $candidate = $value . '-copy';
        for ($number = 2; $taken($candidate); ++$number) {
            $candidate = sprintf('%s-copy-%d', $value, $number);
        }

        return $candidate;
    }
}
