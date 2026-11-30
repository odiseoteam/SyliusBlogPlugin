<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;

/** Frequently asked questions: a list of `faqItem`. */
final class FaqNode extends AbstractContentNode
{
    public function getType(): string
    {
        return 'faq';
    }

    public function toMarkdown(Node $node, array $children): string
    {
        return implode("\n\n", $children);
    }
}
