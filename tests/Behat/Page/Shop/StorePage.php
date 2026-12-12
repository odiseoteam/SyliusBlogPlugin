<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop;

use Behat\Mink\Element\NodeElement;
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

    public function switchLanguage(string $code): void
    {
        $this->getElement('language', ['%code%' => $code])->click();
    }

    public function getBlogArticles(string $block): array
    {
        return array_values(array_map(
            static fn (NodeElement $title): string => $title->getText(),
            $this->getDocument()->findAll('css', sprintf('[data-test-blog-articles=%s] [data-test-article-card-title]', json_encode($block))),
        ));
    }

    public function getBlogArticlesLink(string $block): ?string
    {
        return $this->getDocument()->find('css', sprintf('[data-test-blog-articles=%s] [data-test-blog-articles-link]', json_encode($block)))?->getAttribute('href');
    }

    public function hasBlogArticles(?string $block = null): bool
    {
        return null !== $this->getDocument()->find('css', null === $block ? '[data-test-blog-articles]' : sprintf('[data-test-blog-articles=%s]', json_encode($block)));
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), [
            'blog_menu_item' => '[data-test-menu] [data-test-blog-menu-item]',
            'language' => '[data-test-available-locale="%code%"]',
        ]);

        return $elements;
    }
}
