<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\Publishing;

use League\Flysystem\FilesystemOperator;
use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleImage;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslation;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleDuplicator;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleTransitionApplier;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Uploader\ImageUploaderInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Workflow\Registry;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class ArticlePublishingTest extends DatabaseTestCase
{
    public function testPublishingADraftGivesItThePublicationDateItLacks(): void
    {
        $article = $this->inChannel($this->article('PUBLISH_POST', 'publish-post'));

        self::assertNull($this->applier()->apply($article, 'publish'));
        self::assertSame(ArticleInterface::STATE_PUBLISHED, $article->getState());
        self::assertNotNull($article->getPublishedAt());
    }

    public function testPublishingKeepsADateAlreadySet(): void
    {
        $article = $this->inChannel($this->article('PUBLISH_POST', 'publish-post'));
        $article->setPublishedAt(new \DateTime('2030-01-01 10:00'));

        self::assertNull($this->applier()->apply($article, 'publish'));
        self::assertSame('2030-01-01 10:00', $article->getPublishedAt()?->format('Y-m-d H:i'));
    }

    public function testAnArticleWithoutChannelsIsNotPublished(): void
    {
        $article = $this->article('PUBLISH_POST', 'publish-post');

        self::assertSame('The article needs at least one channel to be published.', $this->applier()->apply($article, 'publish'));
        self::assertSame(ArticleInterface::STATE_DRAFT, $article->getState());
        self::assertNull($article->getPublishedAt());
    }

    public function testUnpublishingKeepsThePublicationDate(): void
    {
        $article = $this->inChannel($this->article('PUBLISH_POST', 'publish-post'));
        $this->applier()->apply($article, 'publish');

        self::assertNull($this->applier()->apply($article, 'unpublish'));
        self::assertSame(ArticleInterface::STATE_DRAFT, $article->getState());
        self::assertNotNull($article->getPublishedAt());
    }

    public function testArchivingKeepsWhenAndRestoringMakesADraft(): void
    {
        $article = $this->article('PUBLISH_POST', 'publish-post');

        self::assertNull($this->applier()->apply($article, 'archive'));
        self::assertSame(ArticleInterface::STATE_ARCHIVED, $article->getState());
        self::assertNotNull($article->getArchivedAt());
        self::assertFalse($this->applier()->can($article, 'publish'));

        self::assertNull($this->applier()->apply($article, 'restore'));
        self::assertSame(ArticleInterface::STATE_DRAFT, $article->getState());
        self::assertNull($article->getArchivedAt());
    }

    public function testReadersSeeOnlyPublishedArticlesOfTheirChannelAndLanguageFromTheirDate(): void
    {
        $web = $this->channel('WEB');
        // Saved before the second channel, which then finds its locale and currency.
        $this->entityManager->flush();
        $mobile = $this->channel('MOBILE');
        $now = new \DateTimeImmutable('2026-06-15 09:00');

        $this->published('SEEN', 'seen', $web, '2026-06-15 09:00');
        $this->published('SCHEDULED', 'scheduled', $web, '2026-06-15 09:01');
        $this->published('ELSEWHERE', 'elsewhere', $mobile, '2026-06-01 10:00');
        $draft = $this->inChannel($this->article('DRAFT', 'draft'), $web);
        $this->entityManager->persist($draft);
        $this->entityManager->flush();

        /** @var list<ArticleInterface> $visible */
        $visible = $this->repository()->createVisibleQueryBuilder($web, 'en_US', $now)->getQuery()->getResult();
        $codes = array_map(static fn (ArticleInterface $article): ?string => $article->getCode(), $visible);

        self::assertSame(['SEEN'], $codes);
        self::assertSame([], $this->repository()->createVisibleQueryBuilder($web, 'es_ES', $now)->getQuery()->getResult());
        self::assertNotNull($this->repository()->findOneVisibleBySlug('seen', $web, 'en_US', $now));
        self::assertNull($this->repository()->findOneVisibleBySlug('scheduled', $web, 'en_US', $now));
    }

    public function testADuplicateIsADraftWithFreeCodesAndSlugsAndItsOwnImage(): void
    {
        $article = $this->published('ORIGINAL', 'original', $this->channel('WEB'), '2026-06-01 10:00');
        $article->addCategory($category = $this->category('coffee'));
        $article->addTag($tag = $this->tag('hot'));
        $this->entityManager->persist($category);
        $this->entityManager->persist($tag);
        $spanish = new ArticleTranslation();
        $spanish->setLocale('es_ES');
        $spanish->setTitle('Original');
        $spanish->setSlug('original-es');
        $spanish->setContent('{"type":"doc","content":[]}');
        $article->addTranslation($spanish);
        $image = new ArticleImage();
        $image->setFile(new File(\dirname(__DIR__, 3) . '/vendor/sylius/sylius/src/Sylius/Behat/Resources/fixtures/mugs.jpg'));
        $this->uploader()->upload($image);
        $article->setImage($image);
        $this->entityManager->flush();

        $copy = $this->duplicator()->duplicate($article);
        $this->entityManager->persist($copy);
        $this->entityManager->flush();
        $second = $this->duplicator()->duplicate($article);

        self::assertSame('ORIGINAL-copy', $copy->getCode());
        self::assertSame('ORIGINAL-copy-2', $second->getCode());
        self::assertSame(ArticleInterface::STATE_DRAFT, $copy->getState());
        self::assertNull($copy->getPublishedAt());
        self::assertSame('original-copy', $copy->getTranslation('en_US')->getSlug());
        self::assertSame('original-es-copy', $copy->getTranslation('es_ES')->getSlug());
        self::assertSame('original-copy-2', $second->getTranslation('en_US')->getSlug());
        self::assertSame('{"type":"doc","content":[]}', $copy->getTranslation('es_ES')->getContent());
        self::assertTrue($copy->hasCategory($category));
        self::assertTrue($copy->hasTag($tag));
        self::assertNotNull($copy->getImage()?->getPath());
        self::assertNotSame($image->getPath(), $copy->getImage()->getPath());
        self::assertTrue($this->storage()->fileExists((string) $copy->getImage()->getPath()));
    }

    private function published(string $code, string $slug, ChannelInterface $channel, string $publishedAt): Article
    {
        $article = $this->inChannel($this->article($code, $slug), $channel);
        $article->setState(ArticleInterface::STATE_PUBLISHED);
        $article->setPublishedAt(new \DateTime($publishedAt));
        $this->entityManager->persist($article);
        $this->entityManager->flush();

        return $article;
    }

    private function inChannel(Article $article, ?ChannelInterface $channel = null): Article
    {
        $article->addChannel($channel ?? $this->channel('WEB'));

        return $article;
    }

    private function applier(): ArticleTransitionApplier
    {
        $registry = self::getContainer()->get('workflow.registry');
        $validator = self::getContainer()->get('validator');
        self::assertInstanceOf(Registry::class, $registry);
        self::assertInstanceOf(ValidatorInterface::class, $validator);

        return new ArticleTransitionApplier($registry->get(new Article(), 'odiseo_blog_article'), $validator);
    }

    /** @return ArticleRepositoryInterface<ArticleInterface> */
    private function repository(): ArticleRepositoryInterface
    {
        $repository = self::getContainer()->get('odiseo_blog.repository.article');
        self::assertInstanceOf(ArticleRepositoryInterface::class, $repository);

        return $repository;
    }

    private function duplicator(): ArticleDuplicator
    {
        $container = self::getContainer();
        $services = [];
        foreach (['odiseo_blog.factory.article', 'odiseo_blog.factory.article_translation', 'odiseo_blog.factory.article_image'] as $id) {
            $services[] = $factory = $container->get($id);
            self::assertInstanceOf(FactoryInterface::class, $factory);
        }
        $translationRepository = $container->get('odiseo_blog.repository.article_translation');
        self::assertInstanceOf(RepositoryInterface::class, $translationRepository);

        /** @phpstan-ignore argument.type, argument.type, argument.type, argument.type */
        return new ArticleDuplicator(...[...$services, $this->repository(), $translationRepository, $this->storage(), $this->uploader()]);
    }

    private function storage(): FilesystemOperator
    {
        $storage = self::getContainer()->get('sylius.storage');
        self::assertInstanceOf(FilesystemOperator::class, $storage);

        return $storage;
    }

    private function uploader(): ImageUploaderInterface
    {
        $uploader = self::getContainer()->get('sylius.uploader.image');
        self::assertInstanceOf(ImageUploaderInterface::class, $uploader);

        return $uploader;
    }
}
