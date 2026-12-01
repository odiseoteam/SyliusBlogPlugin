<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Grid;

use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Sylius\Component\Grid\Data\DataSourceInterface;
use Sylius\Component\Grid\Filtering\FilterInterface;
use Symfony\Component\Clock\ClockInterface;

/** The state of an article, where "published" is what readers see and "scheduled" what they will. */
final class ArticleStateFilter implements FilterInterface
{
    public const SCHEDULED = 'scheduled';

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        if (!is_string($data) || '' === $data) {
            return;
        }

        $expression = $dataSource->getExpressionBuilder();
        $now = $this->clock->now();

        $dataSource->restrict(match ($data) {
            ArticleInterface::STATE_PUBLISHED => $expression->andX(
                $expression->equals('state', ArticleInterface::STATE_PUBLISHED),
                $expression->lessThanOrEqual('publishedAt', $now),
            ),
            self::SCHEDULED => $expression->andX(
                $expression->equals('state', ArticleInterface::STATE_PUBLISHED),
                $expression->greaterThan('publishedAt', $now),
            ),
            default => $expression->equals('state', $data),
        });
    }
}
