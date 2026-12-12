<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;

interface PreviewPageInterface extends SymfonyPageInterface
{
    /** Opens a signed link in the host of the tests. */
    public function follow(string $link): void;

    public function getTitle(): string;

    public function hasDate(): bool;

    public function canBeShared(): bool;

    /** Whether the page says it is a preview. */
    public function isMarked(): bool;

    public function isExpired(): bool;

    public function isFound(): bool;

    public function isHiddenFromSearchEngines(): bool;
}
