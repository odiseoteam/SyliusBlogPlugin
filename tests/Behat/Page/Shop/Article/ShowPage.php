<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article;

use Behat\Mink\Element\NodeElement;
use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

/** The page of an article in the shop. */
final class ShowPage extends SymfonyPage implements ShowPageInterface
{
    public function getRouteName(): string
    {
        return 'odiseo_blog_shop_article_show';
    }

    public function getAuthors(): array
    {
        return array_values(array_map(static fn (NodeElement $author): string => $author->getText(), $this->getDocument()->findAll('css', '[data-test-article-author]')));
    }

    public function getCategory(): ?string
    {
        return $this->getDocument()->find('css', '[data-test-article-category]')?->getText();
    }

    public function getTags(): array
    {
        return array_values(array_map(static fn (NodeElement $tag): string => $tag->getText(), $this->getDocument()->findAll('css', '[data-test-article-tag]')));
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

    public function getProductsOfGrid(string $layout): array
    {
        $grid = $this->getElement('content')->find('css', sprintf('.odiseo-blog-product-grid[data-layout=%s]', json_encode($layout)));

        return null === $grid ? [] : array_values(array_map(
            static fn (NodeElement $name): string => (string) $name->getAttribute('data-test-product-name'),
            $grid->findAll('css', '[data-test-product-name]'),
        ));
    }

    public function getCallToAction(string $text): ?string
    {
        foreach ($this->getElement('content')->findAll('css', '.odiseo-blog-cta a') as $link) {
            if ($link->getText() === $text) {
                return $link->getAttribute('href');
            }
        }

        return null;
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

    public function getTableOfContents(): array
    {
        $entries = [];
        foreach ($this->getDocument()->findAll('css', '[data-test-article-toc] a') as $link) {
            $entries[$link->getText()] = ltrim((string) $link->getAttribute('href'), '#');
        }

        return $entries;
    }

    public function getSectionTitle(string $anchor): ?string
    {
        return $this->getElement('content')->find('css', sprintf('[id=%s]', json_encode($anchor)))?->getText();
    }

    public function getShareLink(string $network): ?string
    {
        return $this->getDocument()->find('css', sprintf('[data-test-share=%s]', json_encode($network)))?->getAttribute('href');
    }

    public function getAddress(): string
    {
        return strtok($this->getSession()->getCurrentUrl(), '?') ?: '';
    }

    public function copyLink(): void
    {
        $button = $this->getElement('copy_link');
        $this->getDocument()->waitFor(5, static fn (): bool => $button->isVisible());
        $button->click();
    }

    public function isLinkCopied(): bool
    {
        $button = $this->getElement('copy_link');

        return true === $this->getDocument()->waitFor(5, static fn (): bool => 'true' === $button->getAttribute('data-copied'));
    }

    public function getLatestArticles(): array
    {
        return array_values(array_map(static fn (NodeElement $title): string => $title->getText(), $this->getDocument()->findAll('css', '[data-test-blog-articles="latest"] [data-test-article-card-title]')));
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
            'copy_link' => '[data-test-copy-link]',
            'title' => '[data-test-article-title]',
        ]);

        return $elements;
    }
}
