<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

/** The home page of the store. */
final class StorePage extends SymfonyPage implements StorePageInterface
{
    public function getRouteName(): string
    {
        return 'sylius_shop_homepage';
    }

    public function hasBlogInTheMenu(): bool
    {
        return $this->hasElement('blog_menu_item');
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), ['blog_menu_item' => '[data-test-menu] [data-test-blog-menu-item]']);

        return $elements;
    }
}
