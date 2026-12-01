<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Validator\Constraints;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class PublishedArticleInChannelValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof PublishedArticleInChannel) {
            throw new UnexpectedTypeException($constraint, PublishedArticleInChannel::class);
        }

        if (!$value instanceof ArticleInterface) {
            throw new UnexpectedValueException($value, ArticleInterface::class);
        }

        if (ArticleInterface::STATE_PUBLISHED !== $value->getState() || !$value->getChannels()->isEmpty()) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->atPath('channels')
            ->addViolation()
        ;
    }
}
