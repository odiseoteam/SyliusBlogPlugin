<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Ui\Shop;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\AuthorInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Blog\ArticleListPageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\StorePageInterface;
use Webmozart\Assert\Assert;

final class BrowsingTheBlogContext implements Context
{
    private ArticleListPageInterface $currentPage;

    public function __construct(
        private readonly ArticleListPageInterface $indexPage,
        private readonly ArticleListPageInterface $categoryPage,
        private readonly ArticleListPageInterface $tagPage,
        private readonly ArticleListPageInterface $authorPage,
        private readonly ArticleListPageInterface $archivePage,
        private readonly StorePageInterface $storePage,
    ) {
        $this->currentPage = $indexPage;
    }

    /** The blocks of the home page of the test application are named after the code they list. */
    private function blockOf(?string $code): string
    {
        return strtolower(str_replace('_', '-', (string) $code));
    }

    #[When('I browse the blog')]
    public function iBrowseTheBlog(): void
    {
        $this->show($this->indexPage, []);
    }

    #[When('I try to browse the blog')]
    public function iTryToBrowseTheBlog(): void
    {
        $this->show($this->indexPage, [], true);
    }

    #[When('I go to the page :page')]
    public function iGoToThePage(int $page): void
    {
        $this->show($this->indexPage, ['page' => $page]);
    }

    #[When('I browse the :category category')]
    public function iBrowseTheCategory(ArticleCategoryInterface $category): void
    {
        $this->show($this->categoryPage, ['slug' => $category->getTranslation('en_US')->getSlug()]);
    }

    #[When('I try to browse the :name category')]
    public function iTryToBrowseTheCategoryNamed(string $name): void
    {
        $this->show($this->categoryPage, ['slug' => strtolower($name)], true);
    }

    #[When('I browse the :tag tag')]
    public function iBrowseTheTag(ArticleTagInterface $tag): void
    {
        $this->show($this->tagPage, ['slug' => $tag->getTranslation('en_US')->getSlug()]);
    }

    #[When('I browse the articles of :author')]
    public function iBrowseTheArticlesOf(AuthorInterface $author): void
    {
        $this->show($this->authorPage, ['slug' => $author->getSlug()]);
    }

    #[When('/^I browse the archive of "(\d{4})-(\d{2})"$/')]
    public function iBrowseTheArticlesOfTheMonth(string $year, string $month): void
    {
        $this->show($this->archivePage, ['year' => $year, 'month' => $month]);
    }

    #[When('I search the blog for :phrase')]
    public function iSearchTheBlogFor(string $phrase): void
    {
        $this->show($this->indexPage, []);
        $this->indexPage->search($phrase);
    }

    #[When('I visit the store')]
    public function iVisitTheStore(): void
    {
        $this->storePage->open(['_locale' => 'en_US']);
    }

    #[Then('the latest articles of the blog should be :first and :second')]
    public function theLatestArticlesOfTheBlogShouldBe(string ...$titles): void
    {
        Assert::same($this->storePage->getBlogArticles('latest'), $titles);
    }

    #[Then('the featured articles of the blog should be :title')]
    public function theFeaturedArticlesOfTheBlogShouldBe(string ...$titles): void
    {
        Assert::same($this->storePage->getBlogArticles('featured'), $titles);
    }

    #[Then('the articles of the :category category should be :first and :second')]
    public function theArticlesOfTheCategoryShouldBe(ArticleCategoryInterface $category, string ...$titles): void
    {
        Assert::same($this->storePage->getBlogArticles($this->blockOf($category->getCode())), $titles);
    }

    #[Then('they should link to the :category category')]
    public function theyShouldLinkToTheCategory(ArticleCategoryInterface $category): void
    {
        Assert::endsWith(
            (string) $this->storePage->getBlogArticlesLink($this->blockOf($category->getCode())),
            '/blog/category/' . $category->getTranslation('en_US')->getSlug(),
        );
    }

    #[Then('the articles tagged with :tag should be :title')]
    public function theArticlesTaggedWithShouldBe(ArticleTagInterface $tag, string ...$titles): void
    {
        Assert::same($this->storePage->getBlogArticles($this->blockOf($tag->getCode())), $titles);
    }

    #[Then('the store should show no articles of the :name category')]
    public function theStoreShouldShowNoArticlesOfTheCategory(string $name): void
    {
        Assert::false($this->storePage->hasBlogArticles($this->blockOf(strtoupper($name))));
    }

    #[Then('the store should show no articles of the blog')]
    public function theStoreShouldShowNoArticlesOfTheBlog(): void
    {
        Assert::false($this->storePage->hasBlogArticles());
    }

    #[Then('/^I should see (\d+) articles?$/')]
    public function iShouldSeeArticles(int $count): void
    {
        Assert::count($this->currentPage->getArticleTitles(), $count);
    }

    #[Then('the first article should be :title')]
    public function theFirstArticleShouldBe(string $title): void
    {
        Assert::same($this->currentPage->getArticleTitles()[0] ?? null, $title);
    }

    #[Then('I should see the featured article :title')]
    public function iShouldSeeTheFeaturedArticle(string $title): void
    {
        Assert::oneOf($title, $this->currentPage->getFeaturedArticleTitles());
    }

    #[Then('I should not see featured articles')]
    public function iShouldNotSeeFeaturedArticles(): void
    {
        Assert::same($this->currentPage->getFeaturedArticleTitles(), []);
    }

    #[Then('I should see the article :title')]
    public function iShouldSeeTheArticle(string $title): void
    {
        Assert::oneOf($title, $this->currentPage->getArticleTitles());
    }

    #[Then('I should not see the article :title')]
    public function iShouldNotSeeTheArticle(string $title): void
    {
        Assert::false(in_array($title, $this->currentPage->getArticleTitles(), true));
    }

    #[Then('I should see the author :name')]
    public function iShouldSeeTheAuthor(string $name): void
    {
        Assert::contains($this->currentPage->getHeader(), $name);
    }

    #[Then('the sidebar should link to the :name category')]
    public function theSidebarShouldLinkToTheCategory(string $name): void
    {
        Assert::true($this->currentPage->hasSidebarLink('categories', $name));
    }

    #[Then('the sidebar should link to the :name tag')]
    public function theSidebarShouldLinkToTheTag(string $name): void
    {
        Assert::true($this->currentPage->hasSidebarLink('tags', $name));
    }

    #[Then('/^the sidebar should list (\d+) articles? in "([^"]+)"$/')]
    public function theSidebarShouldListArticlesIn(int $count, string $month): void
    {
        Assert::same($this->currentPage->countArchivedArticles($month), $count);
    }

    #[Then('I should see :text about the blog')]
    public function iShouldSeeAboutTheBlog(string $text): void
    {
        Assert::contains($this->currentPage->getAbout(), $text);
    }

    #[Then('/^I should be told about (\d+) results? for "([^"]+)"$/')]
    public function iShouldBeToldAboutResultsFor(int $count, string $phrase): void
    {
        $header = $this->currentPage->getHeader();

        Assert::contains($header, $phrase);
        Assert::contains($header, sprintf('%d %s', $count, 1 === $count ? 'result' : 'results'));
    }

    #[Then('I should be told nothing was found for :phrase')]
    public function iShouldBeToldNothingWasFoundFor(string $phrase): void
    {
        Assert::contains($this->currentPage->getMessage(), sprintf('No articles match “%s”', $phrase));
    }

    #[Then('I should be told to type at least 3 letters')]
    public function iShouldBeToldToTypeAtLeast3Letters(): void
    {
        Assert::contains($this->currentPage->getMessage(), 'at least 3 characters');
    }

    #[Then('the menu should link to the blog')]
    public function theMenuShouldLinkToTheBlog(): void
    {
        Assert::true($this->storePage->hasBlogInTheMenu());
    }

    /** @param array<string, mixed> $parameters */
    private function show(ArticleListPageInterface $page, array $parameters, bool $mayFail = false): void
    {
        $this->currentPage = $page;
        $parameters = ['_locale' => 'en_US'] + $parameters;

        $mayFail ? $page->tryToOpen($parameters) : $page->open($parameters);
    }
}
