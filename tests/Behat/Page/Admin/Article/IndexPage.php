<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article;

use Sylius\Behat\Page\Admin\Crud\IndexPage as BaseIndexPage;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\AutocompleteTrait;
use Webmozart\Assert\Assert;

final class IndexPage extends BaseIndexPage implements IndexPageInterface
{
    use AutocompleteTrait;

    public function search(string $phrase): void
    {
        $this->getElement('search_filter')->setValue($phrase);
        $this->filter();
    }

    public function chooseStateFilter(string $state): void
    {
        $this->getElement('state_filter')->selectOption($state);
    }

    public function chooseChannelFilter(string $channelName): void
    {
        $this->getElement('channel_filter')->selectOption($channelName);
    }

    public function choosePublishedBetween(string $from, string $to): void
    {
        $this->getDocument()->fillField('criteria_published_at_from_date', $from);
        $this->getDocument()->fillField('criteria_published_at_to_date', $to);
    }

    public function chooseCategoryFilter(string $categoryName): void
    {
        if (!$this->areFiltersVisible()) {
            $this->toggleFilters();
        }

        $this->selectInAutocomplete($this->getElement('category_filter'), $categoryName);
    }

    public function chooseAuthorFilter(string $authorName): void
    {
        if (!$this->areFiltersVisible()) {
            $this->toggleFilters();
        }

        $this->selectInAutocomplete($this->getElement('author_filter'), $authorName);
    }

    public function applyTransitionTo(string $title, string $transition): void
    {
        $button = $this->getActionsForResource(['title' => $title])->find('css', sprintf('[data-test-action="%s"] button', $transition));
        Assert::notNull($button, sprintf('The article "%s" cannot be %s from the list.', $title, $transition));

        $button->press();
    }

    /** Clicked, not checked: the checkbox of a row has no name, which Panther needs to check it. */
    public function checkArticle(string $title): void
    {
        $checkbox = $this->getTableAccessor()->getRowWithFields($this->getElement('table'), ['title' => $title])->find('css', '.form-check-input');
        Assert::notNull($checkbox, sprintf('The article "%s" cannot be checked.', $title));

        $checkbox->click();
    }

    public function applyBulkTransition(string $transition): void
    {
        $this->getElement('bulk_transition', ['%transition%' => $transition])->press();
        $confirm = $this->getElement('bulk_transition_confirm', ['%transition%' => $transition]);
        $this->getDocument()->waitFor(5, static fn (): bool => $confirm->isVisible());
        $confirm->press();
    }

    public function getWarning(): ?string
    {
        return $this->getDocument()->find('css', '[data-test-sylius-flash-message-type="warning"]')?->getText();
    }

    public function getStateOf(string $title): string
    {
        return $this->getCellForResource('state', ['title' => $title])->getText();
    }

    /** @return array<string, string> */
    protected function getDefinedElements(): array
    {
        /** @var array<string, string> $elements */
        $elements = array_merge(parent::getDefinedElements(), [
            'author_filter' => '#criteria_author',
            'bulk_transition' => '[data-test-bulk-transition="%transition%"]',
            'bulk_transition_confirm' => '[data-test-confirm-bulk-transition="%transition%"]',
            'category_filter' => '#criteria_category',
            'channel_filter' => '#criteria_channel',
            'search_filter' => '#criteria_search_value',
            'state_filter' => '#criteria_state',
        ]);

        return $elements;
    }
}
