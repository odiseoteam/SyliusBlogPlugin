<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;

/** The answer of a `faqItem`: paragraphs and lists. */
final class FaqAnswerNode extends AbstractContentNode
{
    public function getType(): string
    {
        return 'faqAnswer';
    }

    public function toMarkdown(Node $node, array $children): string
    {
        return implode("\n\n", $children);
    }
}
