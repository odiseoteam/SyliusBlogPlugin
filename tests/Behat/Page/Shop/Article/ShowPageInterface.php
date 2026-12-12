<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;

interface ShowPageInterface extends SymfonyPageInterface
{
    public function isFound(): bool;

    public function getTitle(): string;

    /** @return list<string> */
    public function getAuthors(): array;

    public function getCategory(): ?string;

    /** @return list<string> */
    public function getTags(): array;

    public function hasProduct(string $name): bool;

    public function hasImage(string $alt): bool;

    public function countGalleryImages(): int;

    public function hasCallout(string $tone, string $text): bool;

    /** The answer the page gives to a question, or null if it does not ask it. */
    public function getAnswer(string $question): ?string;

    /** @return array<string, string> The anchor of each entry, by its text. */
    public function getTableOfContents(): array;

    public function getSectionTitle(string $anchor): ?string;

    public function getShareLink(string $network): ?string;

    /** The address of the page, without its query. */
    public function getAddress(): string;

    public function copyLink(): void;

    public function isLinkCopied(): bool;

    /** @return list<string> */
    public function getLatestArticles(): array;

    /** @return list<string> The names of the products of the grids drawn as `grid` or `carousel`. */
    public function getProductsOfGrid(string $layout): array;

    /** The address of the call to action with this text, if any. */
    public function getCallToAction(string $text): ?string;
}
