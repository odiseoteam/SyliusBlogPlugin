<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\ArticleVersion;

use Behat\Mink\Element\NodeElement;
use Sylius\Behat\Page\Admin\Crud\IndexPage as BaseIndexPage;
use Webmozart\Assert\Assert;

final class IndexPage extends BaseIndexPage implements IndexPageInterface
{
    public function getSavedBy(string $which): string
    {
        return $this->field($which, 'saved-by')->getText();
    }

    public function getChanges(string $which): string
    {
        return $this->field($which, 'changes')->getText();
    }

    public function isCurrent(string $which): bool
    {
        return $this->row($which)->has('css', '[data-test-current-version]');
    }

    public function view(string $which): void
    {
        $this->field($which, 'show-action')->click();
    }

    public function restore(string $which): void
    {
        $this->field($which, 'confirm-restore')->press();
    }

    private function field(string $which, string $name): NodeElement
    {
        $field = $this->row($which)->find('css', sprintf('[data-test-%s]', $name));
        Assert::notNull($field, sprintf('The %s version has no "%s".', $which, $name));

        return $field;
    }

    private function row(string $which): NodeElement
    {
        $rows = $this->getElement('table')->findAll('css', 'tbody tr');
        Assert::notEmpty($rows, 'The history has no versions.');

        // Newest first.
        return 'latest' === $which ? $rows[0] : $rows[count($rows) - 1];
    }
}
