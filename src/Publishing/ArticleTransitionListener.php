<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Workflow\Event\TransitionEvent;

/** Keeps the dates of an article in step with its transitions. */
final class ArticleTransitionListener
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function onPublish(TransitionEvent $event): void
    {
        $article = $this->article($event);
        if (null === $article->getPublishedAt()) {
            $article->setPublishedAt(\DateTime::createFromImmutable($this->clock->now()));
        }
    }

    public function onArchive(TransitionEvent $event): void
    {
        $this->article($event)->setArchivedAt(\DateTime::createFromImmutable($this->clock->now()));
    }

    public function onRestore(TransitionEvent $event): void
    {
        $this->article($event)->setArchivedAt(null);
    }

    private function article(TransitionEvent $event): ArticleInterface
    {
        $article = $event->getSubject();
        if (!$article instanceof ArticleInterface) {
            throw new \InvalidArgumentException(sprintf('Expected an article, got "%s".', get_debug_type($article)));
        }

        return $article;
    }
}
