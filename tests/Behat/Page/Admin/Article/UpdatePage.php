<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article;

use Sylius\Behat\Page\Admin\Crud\UpdatePage as BaseUpdatePage;
use Webmozart\Assert\Assert;

final class UpdatePage extends BaseUpdatePage implements UpdatePageInterface
{
    use ArticleFormTrait {
        getDefinedElements as getArticleFormElements;
    }

    public function removeImage(): void
    {
        $this->getElement('remove_image')->press();
    }

    public function applyTransition(string $transition): void
    {
        $this->getElement('transition', ['%transition%' => $transition])->press();
    }

    public function hasMessage(string $text): bool
    {
        return str_contains($this->getDocument()->getText(), $text);
    }

    public function duplicate(): void
    {
        $this->getElement('duplicate')->press();
    }

    public function canPreview(): bool
    {
        return $this->hasElement('preview') || $this->hasElement('share_preview');
    }

    public function preview(): void
    {
        $this->getElement('preview')->click();
    }

    public function sharePreview(int $days): string
    {
        $this->getElement('actions')->click();
        $this->getElement('share_preview')->click();

        $link = $this->getElement('preview_link');
        $hasLink = static fn (): bool => '' !== $link->getValue();
        Assert::true($this->getDocument()->waitFor(5, $hasLink), 'There is no link to share.');

        // The link changes with the days it lasts.
        $first = $link->getValue();
        $this->getElement('preview_days')->selectOption((string) $days);
        Assert::true($this->getDocument()->waitFor(5, static fn (): bool => $hasLink() && $link->getValue() !== $first), 'The link does not change with the days.');

        $value = $link->getValue();
        Assert::string($value);

        return $value;
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        return array_merge($this->getArticleFormElements(), [
            'actions' => '[data-test-article-actions]',
            'duplicate' => '[data-test-duplicate]',
            'preview' => 'a[data-test-preview]:not(.disabled)',
            'preview_days' => '[data-test-preview-days]',
            'preview_link' => '[data-test-preview-link]',
            'share_preview' => '[data-test-share-preview]',
            'transition' => '[data-test-transition="%transition%"]',
        ]);
    }
}
