<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleImage;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslationInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Odiseo\SyliusBlogPlugin\Entity\ContentMedia;
use Odiseo\SyliusBlogPlugin\Repository\AuthorRepositoryInterface;
use Sylius\Behat\Service\SharedStorageInterface;
use Sylius\Component\Core\Formatter\StringInflector;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Core\Uploader\ImageUploaderInterface;
use Sylius\Component\Product\Generator\SlugGeneratorInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Webmozart\Assert\Assert;

final class ArticleContext implements Context
{
    /**
     * @param FactoryInterface<ArticleInterface> $articleFactory
     * @param AuthorRepositoryInterface<AuthorInterface> $authorRepository
     * @param FactoryInterface<ArticleTranslationInterface> $translationFactory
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
        private readonly ClockInterface $clock,
        private readonly FactoryInterface $translationFactory,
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
        $this->save($this->publish($this->article($title), $this->clock->now()));
    }

    #[Given('the blog has a published article :title in the :channel channel')]
    public function theBlogHasAPublishedArticleInTheChannel(string $title, ChannelInterface $channel): void
    {
        $article = $this->inNoChannel($this->article($title));
        $article->addChannel($channel);

        $this->save($this->publish($article, $this->clock->now()));
    }

    #[Given('the blog has an article :title scheduled for :date')]
    public function theBlogHasAnArticleScheduledFor(string $title, string $date): void
    {
        $this->save($this->publish($this->article($title), new \DateTimeImmutable($date)));
    }

    #[Given('the blog has an archived article :title')]
    public function theBlogHasAnArchivedArticle(string $title): void
    {
        $article = $this->publish($this->article($title), $this->clock->now());
        $article->setState(ArticleInterface::STATE_ARCHIVED);
        $article->setArchivedAt(\DateTime::createFromImmutable($this->clock->now()));

        $this->save($article);
    }

    #[Given('the blog has an article :title in no channel')]
    public function theBlogHasAnArticleInNoChannel(string $title): void
    {
        $this->save($this->inNoChannel($this->article($title)));
    }

    #[Given('the :article article is in the :category category')]
    public function theArticleIsInTheCategory(ArticleInterface $article, ArticleCategoryInterface $category): void
    {
        $article->addCategory($category);
        $this->manager->flush();
    }

    #[Given('the main category of the :article article is :category')]
    public function theMainCategoryOfTheArticleIs(ArticleInterface $article, ArticleCategoryInterface $category): void
    {
        $article->addCategory($category);
        $article->setMainCategory($category);
        $this->manager->flush();
    }

    #[Given('the :article article is signed by :author')]
    public function theArticleIsSignedBy(ArticleInterface $article, AuthorInterface $author): void
    {
        $article->setAuthors([...$article->getAuthors(), $author]);
        $this->manager->flush();
    }

    #[Given('the :article article is tagged with :tag')]
    public function theArticleIsTaggedWith(ArticleInterface $article, ArticleTagInterface $tag): void
    {
        $article->addTag($tag);
        $this->manager->flush();
    }

    #[Given('the :article article says :text')]
    public function theArticleSays(ArticleInterface $article, string $text): void
    {
        $this->appendToContent($article, ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]);
    }

    #[Given('the :article article has the :file image')]
    public function theArticleHasTheImage(ArticleInterface $article, string $file): void
    {
        $article->setImage($this->image($file));
        $this->manager->flush();
    }

    #[Given('the blog has an article :title published on :date')]
    public function theBlogHasAnArticlePublishedOn(string $title, string $date): void
    {
        $this->save($this->publish($this->article($title), new \DateTimeImmutable($date . ' 10:00')));
    }

    #[Given('the blog has an article :title in the :channel channel')]
    public function theBlogHasAnArticleInTheChannel(string $title, ChannelInterface $channel): void
    {
        $article = $this->inNoChannel($this->article($title));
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
        $article->setImage($this->image($file));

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

    #[Given('the :article article shows the products :first, :second and :third')]
    #[Given('the :article article shows the products :first and :second')]
    public function theArticleShowsTheProducts(ArticleInterface $article, string ...$names): void
    {
        $this->appendToContent($article, ['type' => 'productGrid', 'attrs' => ['codes' => $this->productCodes($names)]]);
    }

    #[Given('the :article article shows the products :first and :second in a carousel')]
    public function theArticleShowsTheProductsInACarousel(ArticleInterface $article, string ...$names): void
    {
        $this->appendToContent($article, ['type' => 'productGrid', 'attrs' => ['codes' => $this->productCodes($names), 'layout' => 'carousel']]);
    }

    #[Given('the :article article shows :limit products of the :taxon taxon')]
    public function theArticleShowsProductsOfTheTaxon(ArticleInterface $article, int $limit, TaxonInterface $taxon): void
    {
        $this->appendToContent($article, ['type' => 'productGrid', 'attrs' => ['taxon' => $taxon->getCode(), 'limit' => $limit]]);
    }

    #[Given('the :article article invites to :text at the product :product')]
    public function theArticleInvitesToAtTheProduct(ArticleInterface $article, string $text, ProductInterface $product): void
    {
        $this->appendToContent($article, ['type' => 'cta', 'attrs' => ['text' => $text, 'target' => 'product', 'code' => $product->getCode()]]);
    }

    #[Given('the :article article invites to :text at the taxon :taxon')]
    public function theArticleInvitesToAtTheTaxon(ArticleInterface $article, string $text, TaxonInterface $taxon): void
    {
        $this->appendToContent($article, ['type' => 'cta', 'attrs' => ['text' => $text, 'target' => 'taxon', 'code' => $taxon->getCode()]]);
    }

    #[Given('/^the ("[^"]+" article) invites to "([^"]+)" at "(https?:[^"]+)"$/')]
    public function theArticleInvitesToAt(ArticleInterface $article, string $text, string $href): void
    {
        $this->appendToContent($article, ['type' => 'cta', 'attrs' => ['text' => $text, 'target' => 'url', 'href' => $href]]);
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

    #[Given('the :article article has the sections :first, :second and :third')]
    #[Given('the :article article has the sections :first and :second')]
    public function theArticleHasTheSections(ArticleInterface $article, string ...$titles): void
    {
        foreach ($titles as $title) {
            $this->appendToContent($article, ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $title]]]);
            $this->appendToContent($article, ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'About ' . $title . '.']]]);
        }
    }

    #[Given('the :article article is featured')]
    public function theArticleIsFeatured(ArticleInterface $article): void
    {
        $article->setFeatured(true);
        $this->manager->flush();
    }

    #[Given('the :article article has been published')]
    public function theArticleHasBeenPublished(ArticleInterface $article): void
    {
        $this->publish($article, $this->clock->now());
        $this->manager->flush();
    }

    #[Given('the :article article is called :title in :code')]
    public function theArticleIsCalledIn(ArticleInterface $article, string $title, string $code): void
    {
        $translation = $this->translationFactory->createNew();
        $translation->setLocale($code);
        $translation->setTitle($title);
        $translation->setSlug($this->slugGenerator->generate($title));
        $article->addTranslation($translation);
        $this->manager->flush();
    }

    #[Given('the :article article has been archived')]
    public function theArticleHasBeenArchived(ArticleInterface $article): void
    {
        $article->setState(ArticleInterface::STATE_ARCHIVED);
        $this->manager->flush();
    }

    /**
     * The codes Sylius gives the products it creates by name.
     *
     * @param array<string> $names
     *
     * @return list<string>
     */
    private function productCodes(array $names): array
    {
        return array_values(array_map(StringInflector::nameToUppercaseCode(...), $names));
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

    private function publish(ArticleInterface $article, \DateTimeInterface $publishedAt): ArticleInterface
    {
        $article->setState(ArticleInterface::STATE_PUBLISHED);
        $article->setPublishedAt(\DateTime::createFromInterface($publishedAt));

        return $article;
    }

    private function inNoChannel(ArticleInterface $article): ArticleInterface
    {
        foreach ($article->getChannels()->toArray() as $channel) {
            $article->removeChannel($channel);
        }

        return $article;
    }

    private function image(string $file): ArticleImage
    {
        $filesPath = $this->minkParameters['files_path'];
        Assert::string($filesPath);
        $image = new ArticleImage();
        $image->setFile(new UploadedFile($filesPath . $file, $file, null, null, true));
        $this->imageUploader->upload($image);

        return $image;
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
