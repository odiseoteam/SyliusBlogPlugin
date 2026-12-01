<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Ui\Admin;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Behat\NotificationType;
use Sylius\Behat\Service\NotificationCheckerInterface;
use Sylius\Behat\Service\SharedStorageInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\ArticleVersion\IndexPageInterface;
use Tests\Odiseo\SyliusBlogPlugin\Behat\Page\Admin\ArticleVersion\ShowPageInterface;
use Webmozart\Assert\Assert;

final class ManagingArticleHistoryContext implements Context
{
    /** @param class-string $versionClass */
    public function __construct(
        private readonly IndexPageInterface $indexPage,
        private readonly ShowPageInterface $showPage,
        private readonly NotificationCheckerInterface $notificationChecker,
        private readonly SharedStorageInterface $sharedStorage,
        private readonly EntityManagerInterface $manager,
        private readonly string $versionClass,
    ) {
    }

    #[When('I browse the history of the :article article')]
    public function iBrowseTheHistoryOfTheArticle(ArticleInterface $article): void
    {
        $this->indexPage->open(['articleId' => $article->getId()]);
    }

    #[When('I view the first version')]
    public function iViewTheFirstVersion(): void
    {
        $this->indexPage->view('first');
    }

    #[When('I restore the first version')]
    public function iRestoreTheFirstVersion(): void
    {
        $this->indexPage->restore('first');
    }

    #[Then('/^I should see (\d+) versions? in the history$/')]
    public function iShouldSeeVersionsInTheHistory(int $count): void
    {
        Assert::same($this->indexPage->countItems(), $count);
    }

    #[Then('the latest version should have been saved by me')]
    public function theLatestVersionShouldHaveBeenSavedByMe(): void
    {
        /** @var AdminUserInterface $administrator */
        $administrator = $this->sharedStorage->get('administrator');

        Assert::contains($this->indexPage->getSavedBy('latest'), (string) $administrator->getUsername());
    }

    #[Then('the latest version should have changed the title in :localeName')]
    public function theLatestVersionShouldHaveChangedTheTitleIn(string $localeName): void
    {
        $changes = $this->indexPage->getChanges('latest');

        Assert::contains($changes, 'Title');
        Assert::contains($changes, $localeName);
    }

    #[Then('the latest version should be the current one')]
    public function theLatestVersionShouldBeTheCurrentOne(): void
    {
        Assert::true($this->indexPage->isCurrent('latest'));
        Assert::false($this->indexPage->isCurrent('first'));
    }

    #[Then('I should see the title :title in :localeCode')]
    public function iShouldSeeTheTitleIn(string $title, string $localeCode): void
    {
        Assert::same($this->showPage->getTitle($localeCode), $title);
    }

    #[Then('I should be able to restore it')]
    public function iShouldBeAbleToRestoreIt(): void
    {
        Assert::true($this->showPage->canRestore());
    }

    #[Then('I should not be able to restore it')]
    public function iShouldNotBeAbleToRestoreIt(): void
    {
        Assert::false($this->showPage->canRestore());
    }

    #[Then('I should be told it is the current version')]
    public function iShouldBeToldItIsTheCurrentVersion(): void
    {
        Assert::true($this->showPage->isCurrent());
    }

    #[Then('I should be notified that the version has been restored')]
    public function iShouldBeNotifiedThatTheVersionHasBeenRestored(): void
    {
        $this->notificationChecker->checkNotification('has been restored', NotificationType::success());
    }

    #[Then('I should be notified that the version could not be restored')]
    public function iShouldBeNotifiedThatTheVersionCouldNotBeRestored(): void
    {
        $this->notificationChecker->checkNotification('could not be restored', NotificationType::failure());
    }

    #[Then('/^the ("[^"]+" article) should have (\d+) versions?$/')]
    public function theArticleShouldHaveVersions(ArticleInterface $article, int $count): void
    {
        $versions = $this->manager->createQueryBuilder()
            ->select('COUNT(version.id)')
            ->from($this->versionClass, 'version')
            ->where('version.article = :article')
            ->setParameter('article', $article->getId())
            ->getQuery()
            ->getSingleScalarResult()
        ;

        Assert::same((int) $versions, $count);
    }
}
