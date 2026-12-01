<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Bundle\ResourceBundle\Event\ResourceControllerEvent;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;

/**
 * "Save and publish" on a draft: the changes are saved, and the article is published with them. When it
 * can't be, such as without a channel, the changes are still saved and the admin is told why.
 */
final class PublishOnSaveListener
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ArticleTransitionApplier $applier,
        private readonly ArticleVisibilityCheckerInterface $visibilityChecker,
    ) {
    }

    public function __invoke(ResourceControllerEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $article = $event->getSubject();
        if (null === $request || !$article instanceof ArticleInterface ||
            ArticleTransitions::TRANSITION_PUBLISH !== $request->request->getString('_transition') ||
            !$this->applier->can($article, ArticleTransitions::TRANSITION_PUBLISH)) {
            return;
        }

        $error = $this->applier->apply($article, ArticleTransitions::TRANSITION_PUBLISH);
        $session = $request->getSession();
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return;
        }

        if (null !== $error) {
            $session->getFlashBag()->add('error', ['message' => 'odiseo_blog.article.saved_not_published', 'parameters' => ['%reason%' => $error]]);

            return;
        }

        $session->getFlashBag()->add('success', [
            'message' => 'odiseo_blog.article.' . ($this->visibilityChecker->isScheduled($article) ? 'schedule' : 'publish'),
            'parameters' => ['%date%' => (string) $article->getPublishedAt()?->format('Y-m-d H:i')],
        ]);
    }
}
