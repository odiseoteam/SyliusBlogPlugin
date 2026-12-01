<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Publishing;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Applies a transition only when the article is still valid after it, such as a published article
 * in no channel: otherwise the article is left as it was. Saving is up to the caller.
 */
final class ArticleTransitionApplier
{
    public function __construct(
        private readonly WorkflowInterface $workflow,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function can(ArticleInterface $article, string $transition): bool
    {
        return $this->workflow->can($article, $transition);
    }

    /** @return string|null Why it was not applied, already translated; null when it was. */
    public function apply(ArticleInterface $article, string $transition): ?string
    {
        if (!$this->can($article, $transition)) {
            throw new \LogicException(sprintf('The "%s" transition cannot be applied to the article "%s".', $transition, (string) $article->getCode()));
        }

        $state = $article->getState();
        $publishedAt = $article->getPublishedAt();
        $archivedAt = $article->getArchivedAt();

        $this->workflow->apply($article, $transition);

        $violations = $this->validator->validate($article, null, ['odiseo_blog']);
        if (0 === count($violations)) {
            return null;
        }

        $article->setState($state);
        $article->setPublishedAt($publishedAt);
        $article->setArchivedAt($archivedAt);

        return (string) $violations->get(0)->getMessage();
    }
}
