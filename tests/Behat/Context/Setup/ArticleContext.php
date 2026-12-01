<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleImage;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Odiseo\SyliusBlogPlugin\Entity\ContentMedia;
use Odiseo\SyliusBlogPlugin\Repository\AuthorRepositoryInterface;
use Sylius\Behat\Service\SharedStorageInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Uploader\ImageUploaderInterface;
use Sylius\Component\Product\Generator\SlugGeneratorInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Webmozart\Assert\Assert;

final class ArticleContext implements Context
{
    /**
     * @param FactoryInterface<ArticleInterface> $articleFactory
     * @param AuthorRepositoryInterface<AuthorInterface> $authorRepository
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        private readonly FactoryInterface $articleFactory,
        private readonly ObjectManager $manager,
        private readonly SlugGeneratorInterface $slugGenerator,
        private readonly SharedStorageInterface $sharedStorage,
        private readonly AuthorRepositoryInterface $authorRepository,
        private readonly ImageUploaderInterface $imageUploader,
        private readonly array|\ArrayAccess $minkParameters,
    ) {
    }

    #[Given('the blog has an article :title')]
    public function theBlogHasAnArticle(string $title): void
    {
        $this->save($this->article($title));
    }

    #[Given('the blog has a published article :title')]
    public function theBlogHasAPublishedArticle(string $title): void
    {
        $article = $this->article($title);
        $article->setState(ArticleInterface::STATE_PUBLISHED);
        $article->setPublishedAt(new \DateTime());

        $this->save($article);
    }

    #[Given('the blog has an article :title published on :date')]
    public function theBlogHasAnArticlePublishedOn(string $title, string $date): void
    {
        $article = $this->article($title);
        $article->setState(ArticleInterface::STATE_PUBLISHED);
        $article->setPublishedAt(new \DateTime($date . ' 10:00'));

        $this->save($article);
    }

    #[Given('the blog has an article :title in the :channel channel')]
    public function theBlogHasAnArticleInTheChannel(string $title, ChannelInterface $channel): void
    {
        $article = $this->article($title);
        foreach ($article->getChannels() as $current) {
            $article->removeChannel($current);
        }
        $article->addChannel($channel);

        $this->save($article);
    }

    #[Given('the blog has an article :title in the :category category')]
    public function theBlogHasAnArticleInTheCategory(string $title, ArticleCategoryInterface $category): void
    {
        $article = $this->article($title);
        $article->addCategory($category);

        $this->save($article);
    }

    #[Given('the blog has an article :title signed by :first and :second')]
    #[Given('the blog has an article :title signed by :first')]
    public function theBlogHasAnArticleSignedBy(string $title, string ...$names): void
    {
        $article = $this->article($title);
        $article->setAuthors(array_map(function (string $name): AuthorInterface {
            $author = $this->authorRepository->findOneBy(['name' => $name]);
            Assert::isInstanceOf($author, AuthorInterface::class, sprintf('Author "%s" does not exist.', $name));

            return $author;
        }, array_values($names)));

        $this->save($article);
    }

    #[Given('the blog has an article :title with the :file image')]
    public function theBlogHasAnArticleWithTheImage(string $title, string $file): void
    {
        $article = $this->article($title);

        $filesPath = $this->minkParameters['files_path'];
        Assert::string($filesPath);
        $image = new ArticleImage();
        $image->setFile(new UploadedFile($filesPath . $file, $file, null, null, true));
        $this->imageUploader->upload($image);
        $article->setImage($image);

        $this->save($article);
    }

    #[Given('the blog has an article :title with the slug :slug')]
    public function theBlogHasAnArticleWithTheSlug(string $title, string $slug): void
    {
        $article = $this->article($title);
        $article->setSlug($slug);

        $this->save($article);
    }

    #[Given('the :article article has been retitled :title')]
    public function theArticleHasBeenRetitled(ArticleInterface $article, string $title): void
    {
        $article->getTranslation('en_US')->setTitle($title);
        $this->manager->flush();
    }

    #[Given('the :article article has been moved to the slug :slug')]
    public function theArticleHasBeenMovedToTheSlug(ArticleInterface $article, string $slug): void
    {
        $article->getTranslation('en_US')->setSlug($slug);
        $this->manager->flush();
    }

    /** A draft in the channel of the store. */
    #[Given('the :article article shows the product :product')]
    public function theArticleShowsTheProduct(ArticleInterface $article, ProductInterface $product): void
    {
        $article->getTranslation('en_US')->setContent(json_encode(['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Our pick:']]],
            ['type' => 'product', 'attrs' => ['code' => $product->getCode()]],
        ]], \JSON_THROW_ON_ERROR));
        $this->manager->flush();
    }

    #[Given('the :article article shows the image :file described as :alt')]
    public function theArticleShowsTheImageDescribedAs(ArticleInterface $article, string $file, string $alt): void
    {
        $this->appendToContent($article, ['type' => 'image', 'attrs' => ['path' => $this->storeMedia($file), 'alt' => $alt]]);
    }

    #[Given('the :article article shows a gallery of :first and :second')]
    public function theArticleShowsAGalleryOf(ArticleInterface $article, string $first, string $second): void
    {
        $this->appendToContent($article, ['type' => 'gallery', 'attrs' => ['images' => [
            ['path' => $this->storeMedia($first), 'alt' => ''],
            ['path' => $this->storeMedia($second), 'alt' => ''],
        ]]]);
    }

    #[Given('the :article article shows the warning :text')]
    public function theArticleShowsTheWarning(ArticleInterface $article, string $text): void
    {
        $this->appendToContent($article, ['type' => 'callout', 'attrs' => ['tone' => 'warning'], 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]],
        ]]);
    }

    #[Given('the :article article answers :question with :answer')]
    public function theArticleAnswersWith(ArticleInterface $article, string $question, string $answer): void
    {
        $this->appendToContent($article, ['type' => 'faq', 'content' => [['type' => 'faqItem', 'content' => [
            ['type' => 'faqQuestion', 'content' => [['type' => 'text', 'text' => $question]]],
            ['type' => 'faqAnswer', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $answer]]]]],
        ]]]]);
    }

    /** Uploads a file of the fixtures as the editor does, and returns its path. */
    private function storeMedia(string $file): string
    {
        $filesPath = $this->minkParameters['files_path'];
        Assert::string($filesPath);
        $media = new ContentMedia();
        $media->setFile(new UploadedFile($filesPath . $file, $file, null, null, true));
        $this->imageUploader->upload($media);
        $this->manager->persist($media);

        return (string) $media->getPath();
    }

    /** @param array<string, mixed> $node */
    private function appendToContent(ArticleInterface $article, array $node): void
    {
        $translation = $article->getTranslation('en_US');
        $document = json_decode($translation->getContent() ?? '', true);
        $content = is_array($document) && is_array($document['content'] ?? null) ? $document['content'] : [];
        $content[] = $node;
        $translation->setContent(json_encode(['type' => 'doc', 'content' => $content], \JSON_THROW_ON_ERROR));
        $this->manager->flush();
    }

    private function article(string $title): ArticleInterface
    {
        $slug = $this->slugGenerator->generate($title);
        $article = $this->articleFactory->createNew();
        $article->setCode(strtoupper(str_replace('-', '_', $slug)));
        $article->setTitle($title);
        $article->setSlug($slug);

        if ($this->sharedStorage->has('channel')) {
            /** @var ChannelInterface $channel */
            $channel = $this->sharedStorage->get('channel');
            $article->addChannel($channel);
        }

        return $article;
    }

    private function save(ArticleInterface $article): void
    {
        $this->manager->persist($article);
        $this->manager->flush();
    }
}
