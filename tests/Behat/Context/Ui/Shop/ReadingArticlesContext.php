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
}
