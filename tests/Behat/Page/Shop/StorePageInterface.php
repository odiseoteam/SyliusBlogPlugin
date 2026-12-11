<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;

interface StorePageInterface extends SymfonyPageInterface
{
    public function hasBlogInTheMenu(): bool;

    /** Picks a language in the header, which every page of the store has. */
    public function switchLanguage(string $code): void;
}
