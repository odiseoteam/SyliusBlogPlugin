<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

final class PreviewPage extends SymfonyPage implements PreviewPageInterface
{
    public function getRouteName(): string
    {
        return 'odiseo_blog_shop_article_preview';
    }

    public function follow(string $link): void
    {
        if (str_starts_with($link, '/')) {
            /** @var string $baseUrl */
            $baseUrl = $this->getParameter('base_url');
            $link = rtrim($baseUrl, '/') . $link;
        }

        $this->getDriver()->visit($link);
    }

    public function getTitle(): string
    {
        return $this->getElement('title')->getText();
    }

    public function hasDate(): bool
    {
        return $this->hasElement('date');
    }

    public function isMarked(): bool
    {
        return $this->hasElement('preview');
    }

    public function isExpired(): bool
    {
        return 410 === $this->getDriver()->getStatusCode() && $this->hasElement('expired');
    }

    public function isFound(): bool
    {
        return 404 !== $this->getDriver()->getStatusCode();
    }

    public function isHiddenFromSearchEngines(): bool
    {
        return str_contains((string) $this->getSession()->getResponseHeader('X-Robots-Tag'), 'noindex');
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), [
            'date' => '[data-test-article] header time',
            'expired' => '[data-test-preview-expired]',
            'preview' => '[data-test-article-preview]',
            'title' => '[data-test-article-title]',
        ]);

        return $elements;
    }
}
