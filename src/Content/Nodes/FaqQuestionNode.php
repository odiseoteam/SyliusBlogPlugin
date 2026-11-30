<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;

/** The question of a `faqItem`: one line of text. */
final class FaqQuestionNode extends AbstractContentNode
{
    public function getType(): string
    {
        return 'faqQuestion';
    }

    public function toMarkdown(Node $node, array $children): string
    {
        return '### ' . implode('', $children);
    }
}
