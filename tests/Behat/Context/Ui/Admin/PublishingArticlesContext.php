<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Ui\Admin;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategoryInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleRepositoryInterface;
use Sylius\Behat\NotificationType;
use Sylius\Behat\Service\NotificationCheckerInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article\IndexPageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\Article\UpdatePageInterface;
use Webmozart\Assert\Assert;

final class PublishingArticlesContext implements Context
{
    /** @param ArticleRepositoryInterface<ArticleInterface> $articleRepository */
    public function __construct(
        private readonly IndexPageInterface $indexPage,
        private readonly UpdatePageInterface $updatePage,
        private readonly NotificationCheckerInterface $notificationChecker,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly ObjectManager $manager,
    ) {
    }

    #[When('I publish it')]
    #[When('I try to publish it')]
    public function iPublishIt(): void
    {
        $this->updatePage->applyTransition('publish');
    }

    #[When('I unpublish it')]
    public function iUnpublishIt(): void
    {
        $this->updatePage->applyTransition('unpublish');
    }

    #[When('I archive it')]
    public function iArchiveIt(): void
    {
        $this->updatePage->applyTransition('archive');
    }

    #[When('I restore it')]
    public function iRestoreIt(): void
    {
        $this->updatePage->applyTransition('restore');
    }

    #[When('I want to modify the article :code')]
    public function iWantToModifyTheArticleWithTheCode(string $code): void
    {
        $this->updatePage->open(['id' => $this->byCode($code)->getId()]);
    }

    #[When('I set its publication date to :dateTime')]
    public function iSetItsPublicationDateTo(string $dateTime): void
    {
        $this->updatePage->setPublicationDate($dateTime);
    }

    #[When('I publish the :article article from the list')]
    public function iPublishTheArticleFromTheList(ArticleInterface $article): void
    {
        $this->indexPage->applyTransitionTo((string) $article->getTitle(), 'publish');
    }

    #[When('I check the :article article')]
    public function iCheckTheArticle(ArticleInterface $article): void
    {
        $this->indexPage->checkArticle((string) $article->getTitle());
    }

    #[When('I publish them')]
    public function iPublishThem(): void
    {
        $this->indexPage->applyBulkTransition('publish');
    }

    #[When('I archive them')]
    public function iArchiveThem(): void
    {
        $this->indexPage->applyBulkTransition('archive');
    }

    #[When('I duplicate it')]
    public function iDuplicateIt(): void
    {
        $this->updatePage->duplicate();
    }

    #[Then('I should be notified that it has been :action')]
    public function iShouldBeNotifiedThatItHasBeen(string $action): void
    {
        $this->notificationChecker->checkNotification(sprintf('has been %s', $action), NotificationType::success());
    }

    #[Then('I should be notified that it needs a channel to be published')]
    public function iShouldBeNotifiedThatItNeedsAChannelToBePublished(): void
    {
        Assert::true($this->updatePage->hasMessage('needs at least one channel to be published'), 'The article was not refused for having no channel.');
    }

    #[Then('/^I should be notified that (\d+) articles? (?:have|has) been (published|archived)$/')]
    public function iShouldBeNotifiedThatArticlesHaveBeen(int $count, string $action): void
    {
        $this->notificationChecker->checkNotification(
            sprintf('%d %s been %s', $count, 1 === $count ? 'article has' : 'articles have', $action),
            NotificationType::success(),
        );
    }

    #[Then('I should be warned that :title has been skipped because it needs a channel')]
    public function iShouldBeWarnedThatHasBeenSkippedBecauseItNeedsAChannel(string $title): void
    {
        Assert::contains((string) $this->indexPage->getWarning(), sprintf('%s: The article needs at least one channel to be published.', $title));
    }

    #[Then('the :article article should be published')]
    public function theArticleShouldBePublished(ArticleInterface $article): void
    {
        Assert::same($this->reload($article)->getState(), ArticleInterface::STATE_PUBLISHED);
    }

    #[Then('the :article article should be archived')]
    public function theArticleShouldBeArchived(ArticleInterface $article): void
    {
        $article = $this->reload($article);

        Assert::same($article->getState(), ArticleInterface::STATE_ARCHIVED);
        Assert::notNull($article->getArchivedAt());
    }

    #[Then('the :article article should have a publication date')]
    public function theArticleShouldHaveAPublicationDate(ArticleInterface $article): void
    {
        Assert::notNull($this->reload($article)->getPublishedAt());
    }

    #[Then('the :article article should be published on :dateTime')]
    public function theArticleShouldBePublishedOn(ArticleInterface $article, string $dateTime): void
    {
        $article = $this->reload($article);

        Assert::same($article->getState(), ArticleInterface::STATE_PUBLISHED);
        Assert::same($article->getPublishedAt()?->format('Y-m-d H:i'), (new \DateTimeImmutable($dateTime))->format('Y-m-d H:i'));
    }

    #[Then('the article :title should be scheduled in the list')]
    public function theArticleShouldBeScheduledInTheList(string $title): void
    {
        $this->indexPage->open();

        Assert::contains($this->indexPage->getStateOf($title), 'Scheduled');
    }

    #[Then('I should be editing the article :code')]
    public function iShouldBeEditingTheArticle(string $code): void
    {
        Assert::true($this->updatePage->isOpen(['id' => $this->byCode($code)->getId()]));
    }

    #[Then('the article :code should be a draft without a publication date')]
    public function theArticleShouldBeADraftWithoutAPublicationDate(string $code): void
    {
        $article = $this->byCode($code);

        Assert::same($article->getState(), ArticleInterface::STATE_DRAFT);
        Assert::null($article->getPublishedAt());
    }

    #[Then('the article :code should have the slug :slug in :localeCode')]
    public function theArticleShouldHaveTheSlugIn(string $code, string $slug, string $localeCode): void
    {
        Assert::same($this->byCode($code)->getTranslation($localeCode)->getSlug(), $slug);
    }

    #[Then('the article :code should be in the :category category')]
    public function theArticleShouldBeInTheCategory(string $code, ArticleCategoryInterface $category): void
    {
        Assert::true($this->byCode($code)->getCategories()->exists(
            static fn (int|string $key, ArticleCategoryInterface $current): bool => $current->getCode() === $category->getCode(),
        ));
    }

    #[Then('the article :code should have its own copy of the image')]
    public function theArticleShouldHaveItsOwnCopyOfTheImage(string $code): void
    {
        $copy = $this->byCode($code)->getImage();
        $original = $this->byCode((string) preg_replace('/-copy(-\d+)?$/', '', $code))->getImage();

        Assert::notNull($copy?->getPath());
        Assert::notNull($original?->getPath());
        Assert::notSame($copy->getPath(), $original->getPath());
    }

    private function byCode(string $code): ArticleInterface
    {
        $this->manager->clear();
        $article = $this->articleRepository->findOneBy(['code' => $code]);
        Assert::isInstanceOf($article, ArticleInterface::class, sprintf('There is no article "%s".', $code));

        return $article;
    }

    private function reload(ArticleInterface $article): ArticleInterface
    {
        $this->manager->clear();
        $reloaded = $this->manager->find($article::class, $article->getId());
        Assert::isInstanceOf($reloaded, ArticleInterface::class);

        return $reloaded;
    }
}
