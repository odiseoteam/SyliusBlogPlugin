<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\Shop;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleAuthor;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategory;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTag;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleCategoryRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleTagRepositoryInterface;
use Odiseo\SyliusBlogPlugin\Shop\ArticleListing;
use Odiseo\SyliusBlogPlugin\Shop\BlogContext;
use Odiseo\SyliusBlogPlugin\Shop\BlogSidebar;
use Odiseo\SyliusBlogPlugin\Shop\LikeArticleSearch;
use Odiseo\SyliusBlogPlugin\Twig\Component\Shop\ArticleCardComponent;
use Odiseo\SyliusBlogPlugin\Twig\Component\Shop\CategoryArticlesComponent;
use Odiseo\SyliusBlogPlugin\Twig\Component\Shop\FeaturedArticlesComponent;
use Odiseo\SyliusBlogPlugin\Twig\Component\Shop\LatestArticlesComponent;
use Odiseo\SyliusBlogPlugin\Twig\Component\Shop\TagArticlesComponent;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\Clock\MockClock;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class BlogListingTest extends DatabaseTestCase
{
    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->channel = $this->channel('WEB');
        $this->entityManager->flush();
    }

    public function testTheSearchLooksInTheTitleTheExcerptAndTheTextWhateverTheCase(): void
    {
        $this->published('TITLE', 'Brewing GUIDE');
        $excerpt = $this->published('EXCERPT', 'Tea time');
        $excerpt->setExcerpt('All about brewing tea.');
        $text = $this->published('TEXT', 'Cold drinks');
        $text->setContent((string) json_encode(['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Brewing cold.']]]]]));
        $this->published('OTHER', 'Mugs');
        $this->entityManager->flush();

        self::assertSame(['EXCERPT', 'TEXT', 'TITLE'], $this->codes($this->listing()->matching('brewing')));
    }

    public function testTheSearchTakesWildcardsLiterally(): void
    {
        $this->published('PERCENT', '100% arabica');
        $this->published('PLAIN', '100 arabica');
        $this->published('UNDERSCORE', 'cold_brew notes');
        $this->published('LETTER', 'coldxbrew notes');
        $this->published('BANG', 'Wow! Coffee');
        $this->entityManager->flush();

        self::assertSame(['PERCENT'], $this->codes($this->listing()->matching('100%')));
        self::assertSame(['UNDERSCORE'], $this->codes($this->listing()->matching('cold_brew')));
        self::assertSame(['BANG'], $this->codes($this->listing()->matching('wow!')));
        self::assertSame([], $this->codes($this->listing()->matching('%%%')));
    }

    public function testACategoryListsItsSubcategoriesButNotItsSiblings(): void
    {
        $coffee = $this->category('coffee');
        $espresso = $this->category('espresso', $coffee);
        $tea = $this->category('tea');
        foreach ([$coffee, $espresso, $tea] as $category) {
            $this->entityManager->persist($category);
        }
        $this->published('IN_COFFEE', 'Brewing')->addCategory($coffee);
        $this->published('IN_ESPRESSO', 'Ristretto')->addCategory($espresso);
        $this->published('IN_TEA', 'Green')->addCategory($tea);
        $this->entityManager->flush();

        self::assertSame(['IN_COFFEE', 'IN_ESPRESSO'], $this->codes($this->listing()->inCategory($coffee)));
        self::assertSame(['IN_ESPRESSO'], $this->codes($this->listing()->inCategory($espresso)));
    }

    public function testTagsAuthorsAndMonthsNarrowTheList(): void
    {
        $tag = $this->tag('hot');
        $author = $this->author('jane');
        $this->entityManager->persist($tag);
        $this->entityManager->persist($author);
        $march = $this->published('MARCH', 'March', '2026-03-31 23:59');
        $march->addTag($tag);
        $byline = new ArticleAuthor();
        $byline->setAuthor($author);
        $march->addArticleAuthor($byline);
        $this->published('APRIL', 'April', '2026-04-01 00:00');
        $this->entityManager->flush();

        self::assertSame(['MARCH'], $this->codes($this->listing()->taggedWith($tag)));
        self::assertSame(['MARCH'], $this->codes($this->listing()->signedBy($author)));
        self::assertSame(['MARCH'], $this->codes($this->listing()->publishedIn(new \DateTimeImmutable('2026-03-15'))));
        self::assertSame(['APRIL'], $this->codes($this->listing()->publishedIn(new \DateTimeImmutable('2026-04-01'))));
    }

    public function testTheNewestComeFirstAndPagesHoldTheArticlesPerPageOfTheChannel(): void
    {
        $this->published('FIRST', 'First', '2026-01-01 10:00');
        $this->published('SECOND', 'Second', '2026-02-01 10:00');
        $this->published('THIRD', 'Third', '2026-03-01 10:00');
        $configuration = $this->configurations()->getConfiguration($this->channel);
        $configuration->setPostsPerPage(2);
        $this->entityManager->persist($configuration);
        $this->entityManager->flush();

        $page = $this->listing()->paginate($this->listing()->all(), 2);

        self::assertSame(3, $page->getNbResults());
        self::assertSame(2, $page->getNbPages());
        self::assertSame(['FIRST'], array_map(static fn (ArticleInterface $article): ?string => $article->getCode(), iterator_to_array($page->getCurrentPageResults(), false)));
    }

    public function testTheLatestLeaveOutTheArticleGivenAndReadersDoNotSee(): void
    {
        $reading = $this->published('READING', 'Reading', '2026-06-10 10:00');
        $this->published('OLD', 'Old', '2026-01-01 10:00');
        $this->published('NEWER', 'Newer', '2026-05-01 10:00');
        $this->published('NEWEST', 'Newest', '2026-06-01 10:00');
        $this->published('SCHEDULED', 'Scheduled', '2026-07-01 10:00');
        $this->entityManager->flush();

        self::assertSame(['NEWEST', 'NEWER'], $this->inOrder($this->listing()->latest(2, $reading)));
        self::assertSame(['READING', 'NEWEST'], $this->inOrder($this->listing()->latest(2)));
        self::assertSame([], $this->listing()->latest(0));
    }

    public function testTheLatestArticlesOfAPageAreCapped(): void
    {
        for ($day = 1; $day <= LatestArticlesComponent::MAX_LIMIT + 1; ++$day) {
            $this->published('DAY_' . $day, 'Day ' . $day, sprintf('2026-05-%02d 10:00', $day));
        }
        $this->entityManager->flush();

        $component = new LatestArticlesComponent($this->listing());
        $component->limit = 100;

        self::assertCount(LatestArticlesComponent::MAX_LIMIT, $component->getArticles());
    }

    public function testACategoryOrATagIsFoundByItsCode(): void
    {
        $coffee = $this->category('COFFEE');
        $espresso = $this->category('ESPRESSO', $coffee);
        $tag = $this->tag('HOT');
        foreach ([$coffee, $espresso, $tag] as $resource) {
            $this->entityManager->persist($resource);
        }
        $this->published('IN_ESPRESSO', 'Ristretto')->addCategory($espresso);
        $this->published('TAGGED', 'Tea')->addTag($tag);
        $this->entityManager->flush();

        $byCategory = new CategoryArticlesComponent($this->listing(), $this->categories());
        $byCategory->category = 'COFFEE';
        $byCategory->findByCode();
        $byTag = new TagArticlesComponent($this->listing(), $this->tags());
        $byTag->tag = 'HOT';
        $byTag->findByCode();
        $unknown = new CategoryArticlesComponent($this->listing(), $this->categories());
        $unknown->category = 'NOWHERE';
        $unknown->findByCode();

        self::assertSame($coffee, $byCategory->category);
        self::assertSame(['IN_ESPRESSO'], $this->inOrder($byCategory->getArticles()));
        self::assertSame(['TAGGED'], $this->inOrder($byTag->getArticles()));
        self::assertNull($unknown->category);
        self::assertSame([], $unknown->getArticles());
    }

    public function testNothingIsListedOutsideTheBlogWhereItIsDisabled(): void
    {
        $this->published('FEATURED', 'Featured')->setFeatured(true);
        $configuration = $this->configurations()->getConfiguration($this->channel);
        $configuration->setEnabled(false);
        $this->entityManager->persist($configuration);
        $this->entityManager->flush();

        $card = new ArticleCardComponent($this->listing());
        $card->code = 'FEATURED';
        $card->findByCode();

        self::assertSame([], (new FeaturedArticlesComponent($this->listing()))->getArticles());
        self::assertSame([], (new LatestArticlesComponent($this->listing()))->getArticles());
        self::assertNull($card->article);
    }

    public function testACardFindsOnlyAnArticleReadersSee(): void
    {
        $this->published('SEEN', 'Seen');
        $draft = $this->article('DRAFT', 'draft');
        $draft->addChannel($this->channel);
        $this->entityManager->persist($draft);
        $this->entityManager->flush();

        $seen = new ArticleCardComponent($this->listing());
        $seen->code = 'SEEN';
        $seen->findByCode();
        $hidden = new ArticleCardComponent($this->listing());
        $hidden->code = 'DRAFT';
        $hidden->findByCode();

        self::assertSame('SEEN', $seen->article?->getCode());
        self::assertNull($hidden->article);
    }

    public function testTheFeaturedAreTheNewestMarkedAndCanBeLeftOutOfTheList(): void
    {
        $this->published('OLD_FEATURED', 'Old featured', '2026-01-01 10:00')->setFeatured(true);
        $this->published('NEW_FEATURED', 'New featured', '2026-05-01 10:00')->setFeatured(true);
        $this->published('PLAIN', 'Plain', '2026-06-01 10:00');
        $this->entityManager->flush();

        $featured = $this->listing()->featured(1);

        self::assertSame(['NEW_FEATURED'], $this->inOrder($featured));
        self::assertSame(['OLD_FEATURED', 'PLAIN'], $this->codes($this->listing()->allBut($featured)));
        self::assertSame(['NEW_FEATURED', 'OLD_FEATURED', 'PLAIN'], $this->codes($this->listing()->allBut([])));
        self::assertSame([], $this->listing()->featured(0));
    }

    public function testTheSidebarListsTheMonthsWithArticlesAndTheTagsInUse(): void
    {
        $used = $this->tag('used');
        $unused = $this->tag('unused');
        $this->entityManager->persist($used);
        $this->entityManager->persist($unused);
        $this->published('MARCH_1', 'March one', '2026-03-02 10:00')->addTag($used);
        $this->published('MARCH_2', 'March two', '2026-03-20 10:00');
        $this->published('MAY', 'May', '2026-05-05 10:00');
        $this->published('LATER', 'Later', '2026-07-01 10:00');
        $this->entityManager->flush();

        $months = array_map(static fn (array $month): array => [$month['month']->format('Y-m'), $month['count']], $this->sidebar()->getMonths());

        self::assertSame([['2026-05', 1], ['2026-03', 2]], $months);
        self::assertSame([['name' => 'Used', 'slug' => 'used']], $this->sidebar()->getTags());
    }

    public function testTheSidebarTreeHasTheCategoriesWrittenInTheLocale(): void
    {
        $coffee = $this->category('coffee');
        $espresso = $this->category('espresso', $coffee);
        $tea = $this->category('tea');
        foreach ([$coffee, $espresso, $tea] as $category) {
            $this->entityManager->persist($category);
        }
        $this->entityManager->flush();

        $tree = $this->sidebar()->getCategories();
        $coffeeNode = array_values(array_filter($tree, static fn (array $node): bool => 'coffee' === $node['slug']))[0] ?? null;

        self::assertNotNull($coffeeNode);
        self::assertSame([['name' => 'Espresso', 'slug' => 'espresso', 'children' => []]], $coffeeNode['children']);
        self::assertContains('tea', array_column($tree, 'slug'));
        self::assertNotContains('espresso', array_column($tree, 'slug'));
        self::assertSame([], $this->sidebar('es_ES')->getCategories());
    }

    private function published(string $code, string $title, string $publishedAt = '2026-06-01 10:00'): Article
    {
        $article = $this->article($code, strtolower($code));
        $article->setTitle($title);
        $article->setState(ArticleInterface::STATE_PUBLISHED);
        $article->setPublishedAt(new \DateTime($publishedAt));
        $article->addChannel($this->channel);
        $this->entityManager->persist($article);

        return $article;
    }

    /** @return list<string|null> Sorted, so only which ones counts. */
    private function codes(QueryBuilder $queryBuilder): array
    {
        /** @var list<ArticleInterface> $articles */
        $articles = $queryBuilder->getQuery()->getResult();
        $codes = array_map(static fn (ArticleInterface $article): ?string => $article->getCode(), $articles);
        sort($codes);

        return $codes;
    }

    /**
     * @param list<ArticleInterface> $articles
     *
     * @return list<string|null>
     */
    private function inOrder(array $articles): array
    {
        return array_map(static fn (ArticleInterface $article): ?string => $article->getCode(), $articles);
    }

    private function listing(): ArticleListing
    {
        return new ArticleListing($this->repository(), new LikeArticleSearch(), $this->context('en_US'), ArticleCategory::class, ArticleAuthor::class);
    }

    private function sidebar(string $localeCode = 'en_US'): BlogSidebar
    {
        return new BlogSidebar($this->entityManager, $this->repository(), $this->context($localeCode), ArticleCategory::class, ArticleTag::class);
    }

    private function context(string $localeCode): BlogContext
    {
        $channelContext = $this->createStub(ChannelContextInterface::class);
        $channelContext->method('getChannel')->willReturn($this->channel);
        $localeContext = $this->createStub(LocaleContextInterface::class);
        $localeContext->method('getLocaleCode')->willReturn($localeCode);

        return new BlogContext($channelContext, $localeContext, $this->configurations(), new MockClock('2026-06-15 09:00'));
    }

    /** @return ArticleRepositoryInterface<ArticleInterface> */
    private function repository(): ArticleRepositoryInterface
    {
        $repository = self::getContainer()->get('odiseo_blog.repository.article');
        self::assertInstanceOf(ArticleRepositoryInterface::class, $repository);

        return $repository;
    }

    /** @return ArticleCategoryRepositoryInterface<ArticleCategoryInterface> */
    private function categories(): ArticleCategoryRepositoryInterface
    {
        /** @var ArticleCategoryRepositoryInterface<ArticleCategoryInterface> $repository */
        $repository = self::getContainer()->get('odiseo_blog.repository.article_category');
        self::assertInstanceOf(ArticleCategoryRepositoryInterface::class, $repository);

        return $repository;
    }

    /** @return ArticleTagRepositoryInterface<ArticleTagInterface> */
    private function tags(): ArticleTagRepositoryInterface
    {
        /** @var ArticleTagRepositoryInterface<ArticleTagInterface> $repository */
        $repository = self::getContainer()->get('odiseo_blog.repository.article_tag');
        self::assertInstanceOf(ArticleTagRepositoryInterface::class, $repository);

        return $repository;
    }

    private function configurations(): BlogChannelConfigurationProviderInterface
    {
        $provider = self::getContainer()->get('odiseo_blog.provider.channel_configuration');
        self::assertInstanceOf(BlogChannelConfigurationProviderInterface::class, $provider);

        return $provider;
    }
}
