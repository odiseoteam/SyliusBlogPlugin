<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Ui;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Preview\PreviewLinks;
use Sylius\Behat\Service\SharedStorageInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Component\Clock\ClockInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article\UpdatePageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article\PreviewPageInterface;
use Webmozart\Assert\Assert;

/** From the article in the admin to its preview in the shop. */
final class PreviewingArticlesContext implements Context
{
    public function __construct(
        private readonly UpdatePageInterface $updatePage,
        private readonly PreviewPageInterface $previewPage,
        private readonly PreviewLinks $previewLinks,
        private readonly SharedStorageInterface $sharedStorage,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Given('I have a preview link of the :article article for :days days')]
    public function iHaveAPreviewLinkOfTheArticleForDays(ArticleInterface $article, int $days): void
    {
        /** @var ChannelInterface $channel */
        $channel = $this->sharedStorage->get('channel');

        $this->sharedStorage->set('preview_link', $this->previewLinks->generate($article, $channel, 'en_US', $this->clock->now()->modify(sprintf('+%d days', $days))));
    }

    #[When('I preview it')]
    public function iPreviewIt(): void
    {
        $this->updatePage->preview();
    }

    #[When('I share its preview for :days days')]
    public function iShareItsPreviewForDays(int $days): void
    {
        $this->sharedStorage->set('preview_link', $this->updatePage->sharePreview($days));
    }

    #[When('I follow a preview link of the :article article')]
    public function iFollowAPreviewLinkOfTheArticle(ArticleInterface $article): void
    {
        $this->iHaveAPreviewLinkOfTheArticleForDays($article, 7);
        $this->iFollowThatLink();
    }

    #[When('I follow that link')]
    #[When('I follow the link I was given')]
    public function iFollowThatLink(): void
    {
        $this->previewPage->follow($this->link());
    }

    #[When('I follow that link altered to last longer')]
    public function iFollowThatLinkAlteredToLastLonger(): void
    {
        $altered = preg_replace_callback('/expires=(\d+)/', static fn (array $match): string => 'expires=' . ((int) $match[1] + 86400), $this->link(), -1, $count);
        Assert::same($count, 1, 'The link says no expiration to alter.');

        $this->previewPage->follow((string) $altered);
    }

    #[Then('I should be previewing :title')]
    public function iShouldBePreviewing(string $title): void
    {
        Assert::same($this->previewPage->getTitle(), $title);
        Assert::true($this->previewPage->isMarked(), 'The page does not say it is a preview.');
    }

    #[Then('it should have no publication date yet')]
    public function itShouldHaveNoPublicationDateYet(): void
    {
        Assert::false($this->previewPage->hasDate());
    }

    #[Then('I should not be able to share it')]
    public function iShouldNotBeAbleToShareIt(): void
    {
        Assert::false($this->previewPage->canBeShared());
    }

    #[Then('I should see :title as readers do')]
    public function iShouldSeeAsReadersDo(string $title): void
    {
        Assert::same($this->previewPage->getTitle(), $title);
        Assert::false($this->previewPage->isMarked(), 'The page says it is a preview.');
    }

    #[Then('I should not be able to preview it')]
    public function iShouldNotBeAbleToPreviewIt(): void
    {
        Assert::false($this->updatePage->canPreview());
    }

    #[Then('search engines should be told not to list it')]
    public function searchEnginesShouldBeToldNotToListIt(): void
    {
        Assert::true($this->previewPage->isHiddenFromSearchEngines());
    }

    #[Then('I should be told that the link has expired')]
    public function iShouldBeToldThatTheLinkHasExpired(): void
    {
        Assert::true($this->previewPage->isExpired());
    }

    #[Then('I should not find the preview')]
    public function iShouldNotFindThePreview(): void
    {
        Assert::false($this->previewPage->isFound());
    }

    private function link(): string
    {
        $link = $this->sharedStorage->get('preview_link');
        Assert::string($link);

        return $link;
    }
}
