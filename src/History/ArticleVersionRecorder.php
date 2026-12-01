<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\History;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\UnitOfWork;
use Odiseo\SyliusBlogPlugin\Entity\ArticleAuthorInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslationInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Odiseo\SyliusBlogPlugin\Repository\ArticleVersionRepositoryInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Keeps a version of each article saved with a change, from any form, API or command, and drops
 * the oldest past the limit.
 */
final class ArticleVersionRecorder
{
    /** @var array<int, ArticleInterface> Articles that got a version in this flush, to trim their history. */
    private array $recorded = [];

    /**
     * @param FactoryInterface<ArticleVersionInterface> $versionFactory
     * @param ArticleVersionRepositoryInterface<ArticleVersionInterface> $versionRepository
     */
    public function __construct(
        private readonly ArticleSnapshotter $snapshotter,
        private readonly FactoryInterface $versionFactory,
        private readonly ArticleVersionRepositoryInterface $versionRepository,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly int $maxVersions,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        /** @var EntityManagerInterface $manager */
        $manager = $args->getObjectManager();
        $unitOfWork = $manager->getUnitOfWork();

        foreach ($this->changedArticles($unitOfWork) as $article) {
            $snapshot = $this->snapshotter->snapshot($article);
            $hash = $this->snapshotter->hash($snapshot);
            $latest = null === $article->getId() ? null : $this->versionRepository->findLatest($article);
            if ($latest?->getHash() === $hash) {
                continue;
            }

            $version = $this->versionFactory->createNew();
            $version->setArticle($article);
            $version->setSnapshot($snapshot);
            $version->setHash($hash);
            $version->setChanges($this->snapshotter->changes($latest?->getSnapshot(), $snapshot));
            $version->setAdminUser($this->adminUser());

            $manager->persist($version);
            $unitOfWork->computeChangeSet($manager->getClassMetadata($version::class), $version);
            $this->recorded[spl_object_id($article)] = $article;
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $recorded = $this->recorded;
        $this->recorded = [];

        foreach ($recorded as $article) {
            $this->versionRepository->removeOldest($article, $this->maxVersions);
        }
    }

    /** @return array<int, ArticleInterface> */
    private function changedArticles(UnitOfWork $unitOfWork): array
    {
        $articles = [];
        // A translation or a byline taken out no longer knows its article: the change of its collection tells.
        foreach ([...$unitOfWork->getScheduledEntityInsertions(), ...$unitOfWork->getScheduledEntityUpdates()] as $entity) {
            $article = match (true) {
                $entity instanceof ArticleInterface => $entity,
                $entity instanceof ArticleTranslationInterface => $entity->getTranslatable(),
                $entity instanceof ArticleAuthorInterface => $entity->getArticle(),
                default => null,
            };
            if ($article instanceof ArticleInterface) {
                $articles[spl_object_id($article)] = $article;
            }
        }

        /** @var PersistentCollection<array-key, object> $collection */
        foreach ([...$unitOfWork->getScheduledCollectionUpdates(), ...$unitOfWork->getScheduledCollectionDeletions()] as $collection) {
            $owner = $collection->getOwner();
            if ($owner instanceof ArticleInterface) {
                $articles[spl_object_id($owner)] = $owner;
            }
        }

        return array_filter($articles, static fn (ArticleInterface $article): bool => !$unitOfWork->isScheduledForDelete($article));
    }

    private function adminUser(): ?AdminUserInterface
    {
        $user = $this->tokenStorage->getToken()?->getUser();

        return $user instanceof AdminUserInterface ? $user : null;
    }
}
