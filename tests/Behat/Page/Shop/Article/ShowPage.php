<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

/** The minimal article page of the test application. */
final class ShowPage extends SymfonyPage implements ShowPageInterface
{
    public function getRouteName(): string
    {
        return 'odiseo_blog_test_article_show';
    }

    public function hasProduct(string $name): bool
    {
        foreach ($this->getElement('content')->findAll('css', '.odiseo-blog-product') as $product) {
            if (str_contains($product->getText(), $name)) {
                return true;
            }
        }

        return false;
    }

    public function hasImage(string $alt): bool
    {
        return null !== $this->getElement('content')->find('css', sprintf('.odiseo-blog-image img[alt=%s]', json_encode($alt)));
    }

    public function countGalleryImages(): int
    {
        return count($this->getElement('content')->findAll('css', '.odiseo-blog-gallery img'));
    }

    public function hasCallout(string $tone, string $text): bool
    {
        foreach ($this->getElement('content')->findAll('css', sprintf('.odiseo-blog-callout[data-tone=%s]', json_encode($tone))) as $callout) {
            if ($callout->getText() === $text) {
                return true;
            }
        }

        return false;
    }

    public function getAnswer(string $question): ?string
    {
        foreach ($this->getElement('content')->findAll('css', '.odiseo-blog-faq details') as $item) {
            if ($item->find('css', 'summary')?->getText() === $question) {
                return $item->find('css', '.odiseo-blog-faq__answer')?->getText();
            }
        }

        return null;
    }

    public function isFound(): bool
    {
        return 404 !== $this->getDriver()->getStatusCode();
    }

    public function getTitle(): string
    {
        return $this->getElement('title')->getText();
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), [
            'content' => '[data-test-article-content]',
            'title' => '[data-test-article-title]',
        ]);

        return $elements;
    }
}
