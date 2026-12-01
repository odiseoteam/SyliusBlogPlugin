<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\ArticleVersion;

use Sylius\Behat\Page\Admin\Crud\IndexPageInterface as BaseIndexPageInterface;

/** `$which` is "first" (the oldest version) or "latest". */
interface IndexPageInterface extends BaseIndexPageInterface
{
    public function getSavedBy(string $which): string;

    public function getChanges(string $which): string;

    public function isCurrent(string $which): bool;

    public function view(string $which): void;

    public function restore(string $which): void;
}
