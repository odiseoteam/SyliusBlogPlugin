<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;
use Symfony\Component\Validator\Constraints as Assert;

/** A box of paragraphs and lists that stands out, with a tone. */
final class CalloutNode extends AbstractContentNode
{
    /** Each tone, with the alert of GitHub that writes it in Markdown. Bootstrap has an alert of the same name. */
    public const TONES = ['info' => 'NOTE', 'success' => 'TIP', 'warning' => 'WARNING', 'danger' => 'CAUTION'];

    public function getType(): string
    {
        return 'callout';
    }

    public function getAttributes(): array
    {
        return ['tone' => 'info'];
    }

    public function getConstraints(): array
    {
        return ['tone' => new Assert\Choice(choices: array_keys(self::TONES))];
    }

    public function getVariables(Node $node): array
    {
        return ['tone' => $this->tone($node)];
    }

    public function toMarkdown(Node $node, array $children): string
    {
        $text = implode("\n\n", $children);

        return sprintf('> [!%s]', self::TONES[$this->tone($node)]) . ('' === $text ? '' : "\n" . MarkdownLines::prefix($text, '> ', '> '));
    }

    private function tone(Node $node): string
    {
        $tone = $this->attribute($node, 'tone');

        return is_string($tone) && isset(self::TONES[$tone]) ? $tone : 'info';
    }
}
