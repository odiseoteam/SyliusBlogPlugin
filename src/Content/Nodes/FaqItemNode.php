<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;

/** A question of a `faq` (`faqQuestion`) and its answer (`faqAnswer`). */
final class FaqItemNode extends AbstractContentNode
{
    public function getType(): string
    {
        return 'faqItem';
    }

    public function toMarkdown(Node $node, array $children): string
    {
        return implode("\n\n", $children);
    }
}
