<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;

interface StorePageInterface extends SymfonyPageInterface
{
    public function hasBlogInTheMenu(): bool;
}
