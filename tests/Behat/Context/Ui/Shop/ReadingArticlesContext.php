<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Ui\Shop;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Behat\Service\Setter\ChannelContextSetterInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Shop\Article\ShowPageInterface;
use Webmozart\Assert\Assert;

final class ReadingArticlesContext implements Context
{
    public function __construct(
        private readonly ShowPageInterface $showPage,
        private readonly ChannelContextSetterInterface $channelContextSetter,
    ) {
    }

    #[When('I read the :article article')]
    public function iReadTheArticle(ArticleInterface $article): void
    {
        $this->showPage->open(['_locale' => 'en_US', 'slug' => $article->getTranslation('en_US')->getSlug()]);
    }

    #[When('I try to read the :article article')]
    public function iTryToReadTheArticle(ArticleInterface $article): void
    {
        $this->showPage->tryToOpen(['_locale' => 'en_US', 'slug' => $article->getTranslation('en_US')->getSlug()]);
    }

    #[When('I try to read the :article article in the :channel channel')]
    public function iTryToReadTheArticleInTheChannel(ArticleInterface $article, ChannelInterface $channel): void
    {
        $this->channelContextSetter->setChannel($channel);
        $this->iTryToReadTheArticle($article);
    }

    #[When('I try to read the article at :slug')]
    public function iTryToReadTheArticleAt(string $slug): void
    {
        $this->showPage->tryToOpen(['_locale' => 'en_US', 'slug' => $slug]);
    }

    #[Then('I should be reading :title at :slug')]
    public function iShouldBeReadingAt(string $title, string $slug): void
    {
        $this->showPage->verify(['_locale' => 'en_US', 'slug' => $slug]);
        Assert::same($this->showPage->getTitle(), $title);
    }

    #[Then('I should not find it')]
    public function iShouldNotFindIt(): void
    {
        Assert::false($this->showPage->isFound());
    }

    #[Then('I should be reading :title')]
    public function iShouldBeReading(string $title): void
    {
        Assert::same($this->showPage->getTitle(), $title);
    }

    #[Then('I should see it was written by :name')]
    public function iShouldSeeItWasWrittenBy(string $name): void
    {
        Assert::oneOf($name, $this->showPage->getAuthors());
    }

    #[Then('I should see it is in the :name category')]
    public function iShouldSeeItIsInTheCategory(string $name): void
    {
        Assert::same($this->showPage->getCategory(), $name);
    }

    #[Then('I should see it is tagged with :name')]
    public function iShouldSeeItIsTaggedWith(string $name): void
    {
        Assert::oneOf($name, $this->showPage->getTags());
    }

    #[Then('I should see the product :product in it')]
    public function iShouldSeeTheProductInIt(ProductInterface $product): void
    {
        Assert::true($this->showPage->hasProduct((string) $product->getName()));
    }

    #[Then('I should not see the product :product in it')]
    public function iShouldNotSeeTheProductInIt(ProductInterface $product): void
    {
        Assert::false($this->showPage->hasProduct((string) $product->getName()));
    }

    #[Then('I should see a grid of the products :first, :second and :third in it')]
    #[Then('I should see a grid of the products :first and :second in it')]
    #[Then('I should see a grid of the product :first in it')]
    public function iShouldSeeAGridOfTheProductsInIt(string ...$names): void
    {
        Assert::same($this->showPage->getProductsOfGrid('grid'), $names);
    }

    #[Then('I should see a carousel of the products :first and :second in it')]
    public function iShouldSeeACarouselOfTheProductsInIt(string ...$names): void
    {
        Assert::same($this->showPage->getProductsOfGrid('carousel'), $names);
    }

    #[Then('I should see the button :text leading to the product :product')]
    public function iShouldSeeTheButtonLeadingToTheProduct(string $text, ProductInterface $product): void
    {
        Assert::endsWith((string) $this->showPage->getCallToAction($text), '/products/' . $product->getSlug());
    }

    #[Then('I should see the button :text leading to the taxon :taxon')]
    public function iShouldSeeTheButtonLeadingToTheTaxon(string $text, TaxonInterface $taxon): void
    {
        Assert::endsWith((string) $this->showPage->getCallToAction($text), '/taxons/' . $taxon->getSlug());
    }

    #[Then('/^I should see the button "([^"]+)" leading to "([^"]+)"$/')]
    public function iShouldSeeTheButtonLeadingTo(string $text, string $href): void
    {
        Assert::same($this->showPage->getCallToAction($text), $href);
    }

    #[Then('I should not see the button :text')]
    public function iShouldNotSeeTheButton(string $text): void
    {
        Assert::null($this->showPage->getCallToAction($text));
    }

    #[Then('I should see the image :alt in it')]
    public function iShouldSeeTheImageInIt(string $alt): void
    {
        Assert::true($this->showPage->hasImage($alt));
    }

    #[Then('I should see a gallery of :count images in it')]
    public function iShouldSeeAGalleryOfImagesInIt(int $count): void
    {
        Assert::same($this->showPage->countGalleryImages(), $count);
    }

    #[Then('I should see the warning :text in it')]
    public function iShouldSeeTheWarningInIt(string $text): void
    {
        Assert::true($this->showPage->hasCallout('warning', $text));
    }

    #[Then('I should see the question :question answered with :answer in it')]
    public function iShouldSeeTheQuestionAnsweredWithInIt(string $question, string $answer): void
    {
        Assert::same($this->showPage->getAnswer($question), $answer);
    }

    #[Then('the table of contents should list :first, :second and :third')]
    public function theTableOfContentsShouldList(string ...$titles): void
    {
        Assert::same(array_keys($this->showPage->getTableOfContents()), $titles);
    }

    #[Then('each entry of the table of contents should lead to its section')]
    public function eachEntryOfTheTableOfContentsShouldLeadToItsSection(): void
    {
        foreach ($this->showPage->getTableOfContents() as $title => $anchor) {
            Assert::same($this->showPage->getSectionTitle($anchor), $title);
        }
    }

    #[Then('I should not see a table of contents')]
    public function iShouldNotSeeATableOfContents(): void
    {
        Assert::same($this->showPage->getTableOfContents(), []);
    }

    #[Then('I should be able to share it on WhatsApp, X, LinkedIn, Facebook and by email')]
    public function iShouldBeAbleToShareItOnTheNetworks(): void
    {
        foreach (['whatsapp', 'x', 'linkedin', 'facebook', 'email'] as $network) {
            $this->assertSharesTheArticle($network);
        }
    }

    #[Then('I should be able to share it on Pinterest')]
    public function iShouldBeAbleToShareItOnPinterest(): void
    {
        $this->assertSharesTheArticle('pinterest');
    }

    #[Then('I should not be able to share it on Pinterest')]
    public function iShouldNotBeAbleToShareItOnPinterest(): void
    {
        Assert::null($this->showPage->getShareLink('pinterest'));
    }

    #[When('I copy its link')]
    public function iCopyItsLink(): void
    {
        $this->showPage->copyLink();
    }

    #[Then('I should be told the link was copied')]
    public function iShouldBeToldTheLinkWasCopied(): void
    {
        Assert::true($this->showPage->isLinkCopied());
    }

    #[Then('I should see the latest articles :first, :second and :third')]
    public function iShouldSeeTheLatestArticles(string ...$titles): void
    {
        Assert::same($this->showPage->getLatestArticles(), $titles);
    }

    #[Then('I should not see the latest articles')]
    public function iShouldNotSeeTheLatestArticles(): void
    {
        Assert::same($this->showPage->getLatestArticles(), []);
    }

    /** The link of the network carries the address of the article. */
    private function assertSharesTheArticle(string $network): void
    {
        $link = $this->showPage->getShareLink($network);
        Assert::notNull($link, sprintf('There is no link to share on %s.', $network));
        Assert::contains(rawurldecode($link), $this->showPage->getAddress());
    }
}
