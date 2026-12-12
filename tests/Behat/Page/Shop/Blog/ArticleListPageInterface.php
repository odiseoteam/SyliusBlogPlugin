<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Blog;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;

/** A page of the blog that lists articles: the index, a category, a tag, an author or a month. */
interface ArticleListPageInterface extends SymfonyPageInterface
{
    public function isFound(): bool;

    /** @return list<string> */
    public function getArticleTitles(): array;

    /** @return list<string> */
    public function getFeaturedArticleTitles(): array;

    public function getHeader(): string;

    public function getMessage(): string;

    public function getAbout(): string;

    public function hasSidebarLink(string $section, string $name): bool;

    public function countArchivedArticles(string $month): ?int;

    public function search(string $phrase): void;
}
