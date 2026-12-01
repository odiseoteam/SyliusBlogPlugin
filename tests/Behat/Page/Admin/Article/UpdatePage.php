<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article;

use Sylius\Behat\Page\Admin\Crud\UpdatePage as BaseUpdatePage;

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

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        return array_merge($this->getArticleFormElements(), [
            'duplicate' => '[data-test-duplicate]',
            'transition' => '[data-test-transition="%transition%"]',
        ]);
    }
}
