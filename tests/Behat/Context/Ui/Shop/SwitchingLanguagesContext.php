<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Ui\Shop;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article\ShowPageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Blog\ArticleListPageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\StorePageInterface;
use Webmozart\Assert\Assert;

final class SwitchingLanguagesContext implements Context
{
    public function __construct(
        private readonly StorePageInterface $storePage,
        private readonly ShowPageInterface $articlePage,
        private readonly ArticleListPageInterface $indexPage,
        private readonly ArticleListPageInterface $categoryPage,
        private readonly ArticleListPageInterface $tagPage,
        private readonly ArticleListPageInterface $authorPage,
        private readonly ArticleListPageInterface $archivePage,
    ) {
    }

    #[When('I switch to :code')]
    public function iSwitchTo(string $code): void
    {
        $this->storePage->switchLanguage($code);
    }

    #[Then('I should be reading :title at :slug in :code')]
    public function iShouldBeReadingAtIn(string $title, string $slug, string $code): void
    {
        $this->assertOpen($this->articlePage, ['_locale' => $code, 'slug' => $slug]);
        Assert::same($this->articlePage->getTitle(), $title);
    }

    #[Then('I should be browsing the blog in :code')]
    public function iShouldBeBrowsingTheBlogIn(string $code): void
    {
        $this->assertOpen($this->indexPage, ['_locale' => $code]);
    }

    #[Then('I should be browsing the category at :slug in :code')]
    public function iShouldBeBrowsingTheCategoryAtIn(string $slug, string $code): void
    {
        $this->assertOpen($this->categoryPage, ['_locale' => $code, 'slug' => $slug]);
    }

    #[Then('I should be browsing the tag at :slug in :code')]
    public function iShouldBeBrowsingTheTagAtIn(string $slug, string $code): void
    {
        $this->assertOpen($this->tagPage, ['_locale' => $code, 'slug' => $slug]);
    }

    #[Then('I should be browsing the author at :slug in :code')]
    public function iShouldBeBrowsingTheAuthorAtIn(string $slug, string $code): void
    {
        $this->assertOpen($this->authorPage, ['_locale' => $code, 'slug' => $slug]);
    }

    #[Then('/^I should be browsing the archive of "(\d{4})-(\d{2})" in "([^"]+)"$/')]
    public function iShouldBeBrowsingTheArchiveOfIn(string $year, string $month, string $code): void
    {
        $this->assertOpen($this->archivePage, ['_locale' => $code, 'year' => $year, 'month' => $month]);
    }

    #[Then('I should be in the store in :code')]
    public function iShouldBeInTheStoreIn(string $code): void
    {
        $this->assertOpen($this->storePage, ['_locale' => $code]);
    }

    /** @param array<string, string> $parameters */
    private function assertOpen(SymfonyPageInterface $page, array $parameters): void
    {
        $page->verify($parameters);
    }
}
