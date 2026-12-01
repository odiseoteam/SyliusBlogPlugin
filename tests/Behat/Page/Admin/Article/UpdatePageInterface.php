<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article;

use Sylius\Behat\Page\Admin\Crud\UpdatePageInterface as BaseUpdatePageInterface;

interface UpdatePageInterface extends BaseUpdatePageInterface, ArticleFormInterface
{
    public function isCodeDisabled(): bool;

    public function removeImage(): void;

    /** Presses the button of a transition, or confirms it when it asks first. */
    public function applyTransition(string $transition): void;

    public function hasMessage(string $text): bool;

    public function duplicate(): void;
}
