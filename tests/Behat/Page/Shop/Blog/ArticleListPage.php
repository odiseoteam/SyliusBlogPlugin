<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Blog;

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;
use Symfony\Component\Routing\RouterInterface;

final class ArticleListPage extends SymfonyPage implements ArticleListPageInterface
{
    /** @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        RouterInterface $router,
        private readonly string $routeName,
    ) {
        parent::__construct($session, $minkParameters, $router);
    }

    public function getRouteName(): string
    {
        return $this->routeName;
    }

    public function isFound(): bool
    {
        return 404 !== $this->getDriver()->getStatusCode();
    }

    public function getArticleTitles(): array
    {
        return array_values(array_map(
            static fn (NodeElement $title): string => $title->getText(),
            $this->getDocument()->findAll('css', '[data-test-articles] [data-test-article-card-title]'),
        ));
    }

    public function getFeaturedArticleTitles(): array
    {
        return array_values(array_map(
            static fn (NodeElement $title): string => $title->getText(),
            $this->getDocument()->findAll('css', '[data-test-featured-articles] [data-test-article-card-title]'),
        ));
    }

    public function getHeader(): string
    {
        return $this->getElement('header')->getText();
    }

    public function getMessage(): string
    {
        return $this->getElement('message')->getText();
    }

    public function getAbout(): string
    {
        return $this->getElement('about')->getText();
    }

    public function hasSidebarLink(string $section, string $name): bool
    {
        return $this->getElement('sidebar_section', ['%section%' => $section])->hasLink($name);
    }

    public function countArchivedArticles(string $month): ?int
    {
        foreach ($this->getElement('sidebar_section', ['%section%' => 'archive'])->findAll('css', 'li') as $item) {
            if (str_starts_with($item->getText(), $month)) {
                return (int) $item->find('css', '[data-test-count]')?->getText();
            }
        }

        return null;
    }

    public function search(string $phrase): void
    {
        $this->getElement('search_field')->setValue($phrase);
        $this->getElement('search_button')->press();
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), [
            'about' => '[data-test-blog-about]',
            'header' => '[data-test-blog-header]',
            'message' => '[data-test-blog-message]',
            'search_button' => '[data-test-blog-search] button',
            'search_field' => '[data-test-blog-search] input[name="q"]',
            'sidebar_section' => '[data-test-blog-sidebar="%section%"]',
        ]);

        return $elements;
    }
}
