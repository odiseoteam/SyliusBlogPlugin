<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\ArticleVersion;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

final class ShowPage extends SymfonyPage implements ShowPageInterface
{
    public function getRouteName(): string
    {
        return 'odiseo_blog_admin_article_version_show';
    }

    public function getTitle(string $localeCode): string
    {
        return $this->getElement('title', ['%locale%' => $localeCode])->getText();
    }

    public function isCurrent(): bool
    {
        return $this->hasElement('current_version');
    }

    public function canRestore(): bool
    {
        return $this->hasElement('restore');
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), [
            'current_version' => '[data-test-current-version]',
            'restore' => '[data-test-confirm-restore]',
            'title' => '[data-test-title="%locale%"]',
        ]);

        return $elements;
    }
}
