<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\UnitOfWork;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleSlugRedirectInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslationInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Clock\ClockInterface;

/** Keeps the old slug of an article that changes it, from any form, API or command, once readers could have seen it. */
final class ArticleSlugRedirectListener
{
    /**
     * @param FactoryInterface<ArticleSlugRedirectInterface> $redirectFactory
     * @param RepositoryInterface<ArticleSlugRedirectInterface> $redirectRepository
     */
    public function __construct(
        private readonly FactoryInterface $redirectFactory,
        private readonly RepositoryInterface $redirectRepository,
        private readonly ClockInterface $clock,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        /** @var EntityManagerInterface $manager */
        $manager = $args->getObjectManager();
        $unitOfWork = $manager->getUnitOfWork();

        foreach ($unitOfWork->getScheduledEntityUpdates() as $translation) {
            $article = $translation instanceof ArticleTranslationInterface ? $translation->getTranslatable() : null;
            $change = $unitOfWork->getEntityChangeSet($translation)['slug'] ?? null;
            if (!$translation instanceof ArticleTranslationInterface || !$article instanceof ArticleInterface || null === $change) {
                continue;
            }

            [$old, $new] = [$change[0], $change[1]];
            $locale = (string) $translation->getLocale();

            // Back at a slug it had, which leads nowhere else now.
            $redirect = is_string($new) ? $this->find($locale, $new) : null;
            if (null !== $redirect && $redirect->getArticle() === $article) {
                $manager->remove($redirect);
            }

            if (is_string($old) && '' !== $old && $this->wasOut($article, $unitOfWork)) {
                $this->record($manager, $article, $locale, $old);
            }
        }
    }

    private function record(EntityManagerInterface $manager, ArticleInterface $article, string $locale, string $slug): void
    {
        $redirect = $this->find($locale, $slug) ?? $this->redirectFactory->createNew();
        $redirect->setArticle($article);
        $redirect->setLocale($locale);
        $redirect->setSlug($slug);

        $manager->persist($redirect);
        $manager->getUnitOfWork()->computeChangeSet($manager->getClassMetadata($redirect::class), $redirect);
    }

    private function find(string $locale, string $slug): ?ArticleSlugRedirectInterface
    {
        return $this->redirectRepository->findOneBy(['locale' => $locale, 'slug' => $slug]);
    }

    /** Whether its publication date had come before this save. */
    private function wasOut(ArticleInterface $article, UnitOfWork $unitOfWork): bool
    {
        $change = $unitOfWork->getEntityChangeSet($article)['publishedAt'] ?? null;
        $publishedAt = null === $change ? $article->getPublishedAt() : $change[0];

        return $publishedAt instanceof \DateTimeInterface && $publishedAt <= $this->clock->now();
    }
}
