<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\Shop;

use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategory;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryTranslation;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTag;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagTranslation;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslation;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\AlternateUrlResolver;
use Odiseo\SyliusBlogPlugin\Shop\BlogContext;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class AlternateUrlResolverTest extends DatabaseTestCase
{
    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->channel = $this->channel('ALTERNATE');
        $this->entityManager->flush();
    }

    public function testAnArticleTakesItsSlugInTheLanguage(): void
    {
        $this->translatedArticle('brewing', 'preparacion');

        self::assertSame('/es_ES/blog/preparacion', $this->resolve('article_show', 'brewing'));
        self::assertNull($this->resolve('article_show', 'brewing', 'fr_FR'));
        self::assertNull($this->resolve('article_show', 'nothing'));
    }

    public function testAnArticleAlreadyLoadedForItsPageTakesItToo(): void
    {
        $this->translatedArticle('brewing', 'preparacion');
        $this->entityManager->clear();
        self::assertNotNull($this->articles()->findOneVisibleBySlug('brewing', $this->channel, 'en_US', new \DateTime('2026-06-15')));

        self::assertSame('/es_ES/blog/preparacion', $this->resolve('article_show', 'brewing'));
    }

    public function testAnArticleReadersDoNotSeeHasNone(): void
    {
        $this->translatedArticle('brewing', 'preparacion', ArticleInterface::STATE_DRAFT);

        self::assertNull($this->resolve('article_show', 'brewing'));
    }

    public function testACategoryAndATagTakeTheirSlugInTheLanguage(): void
    {
        $category = $this->category('alternate-coffee');
        $translation = new ArticleCategoryTranslation();
        $translation->setLocale('es_ES');
        $translation->setName('Café');
        $translation->setSlug('alternate-cafe');
        $category->addTranslation($translation);
        $tag = $this->tag('alternate-hot');
        $translation = new ArticleTagTranslation();
        $translation->setLocale('es_ES');
        $translation->setName('Caliente');
        $translation->setSlug('alternate-caliente');
        $tag->addTranslation($translation);
        $this->entityManager->persist($category);
        $this->entityManager->persist($tag);
        $this->entityManager->flush();

        self::assertSame('/es_ES/blog/category/alternate-cafe', $this->resolve('category_show', 'alternate-coffee'));
        self::assertNull($this->resolve('category_show', 'alternate-coffee', 'fr_FR'));
        self::assertSame('/es_ES/blog/tag/alternate-caliente', $this->resolve('tag_show', 'alternate-hot'));
        self::assertNull($this->resolve('tag_show', 'alternate-coffee'));
    }

    public function testAnAuthorKeepsTheirSlug(): void
    {
        self::assertSame('/es_ES/blog/author/jane', $this->resolve('author_show', 'jane'));
    }

    public function testThePreviewAndThePagesOutsideTheBlogHaveNone(): void
    {
        self::assertNull($this->resolver()->resolve('odiseo_blog_shop_article_preview', ['_locale' => 'en_US', 'code' => 'POST'], 'en_US', 'es_ES'));
        self::assertNull($this->resolver()->resolve('sylius_shop_homepage', ['_locale' => 'en_US'], 'en_US', 'es_ES'));
    }

    private function resolve(string $page, string $slug, string $toLocale = 'es_ES'): ?string
    {
        return $this->resolver()->resolve('odiseo_blog_shop_' . $page, ['_locale' => 'en_US', 'slug' => $slug], 'en_US', $toLocale);
    }

    private function translatedArticle(string $slug, string $spanishSlug, string $state = ArticleInterface::STATE_PUBLISHED): void
    {
        $article = $this->article('ALTERNATE_POST', $slug);
        $spanish = new ArticleTranslation();
        $spanish->setLocale('es_ES');
        $spanish->setTitle('Preparación');
        $spanish->setSlug($spanishSlug);
        $article->addTranslation($spanish);
        $article->setState($state);
        $article->setPublishedAt(new \DateTime('2026-06-01 10:00'));
        $article->addChannel($this->channel);
        $this->entityManager->persist($article);
        $this->entityManager->flush();
    }

    private function resolver(): AlternateUrlResolver
    {
        $channelContext = $this->createStub(ChannelContextInterface::class);
        $channelContext->method('getChannel')->willReturn($this->channel);
        $urlGenerator = self::getContainer()->get('router');
        self::assertInstanceOf(UrlGeneratorInterface::class, $urlGenerator);

        return new AlternateUrlResolver(
            new BlogContext(
                $channelContext,
                $this->createStub(LocaleContextInterface::class),
                $this->createStub(BlogChannelConfigurationProviderInterface::class),
                new MockClock('2026-06-15 09:00'),
            ),
            $this->articles(),
            $this->entityManager,
            $urlGenerator,
            ArticleCategory::class,
            ArticleTag::class,
        );
    }

    /** @return ArticleRepositoryInterface<ArticleInterface> */
    private function articles(): ArticleRepositoryInterface
    {
        $repository = self::getContainer()->get('odiseo_blog.repository.article');
        self::assertInstanceOf(ArticleRepositoryInterface::class, $repository);

        return $repository;
    }
}
