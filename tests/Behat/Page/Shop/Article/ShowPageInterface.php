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
}
