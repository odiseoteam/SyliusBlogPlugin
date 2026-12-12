<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;
use Odiseo\SyliusBlogPlugin\Content\Marks\LinkMark;
use Odiseo\SyliusBlogPlugin\Content\Product\CatalogLinks;
use Odiseo\SyliusBlogPlugin\Content\Product\ProductFinderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** A button to an address, a product or a taxon. Not shown when the product or the taxon isn't in the shop. */
final class CtaNode extends AbstractContentNode implements PreloadingNodeInterface
{
    public const TARGETS = ['url', 'product', 'taxon'];

    public const STYLES = ['primary', 'secondary', 'link'];

    public const MAX_TEXT = 100;

    public function __construct(
        private readonly ProductFinderInterface $productFinder,
        private readonly CatalogLinks $links,
    ) {
    }

    public function getType(): string
    {
        return 'cta';
    }

    public function getAttributes(): array
    {
        return ['text' => '', 'target' => 'url', 'href' => null, 'code' => null, 'style' => 'primary'];
    }

    public function getConstraints(): array
    {
        return [
            'text' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: self::MAX_TEXT)],
            'target' => new Assert\Choice(choices: self::TARGETS),
            'href' => [new Assert\Type('string'), new Assert\Regex(pattern: LinkMark::HREF, message: 'odiseo_blog.content.link.invalid_href')],
            'code' => [new Assert\Type('string'), new Assert\Regex(ProductNode::CODE)],
            'style' => new Assert\Choice(choices: self::STYLES),
        ];
    }

    public function preload(Node $document): void
    {
        $codes = $this->productCodes($document);
        if ([] !== $codes) {
            $this->productFinder->preload(array_values(array_unique($codes)));
        }
    }

    public function getVariables(Node $node): array
    {
        $style = $this->attribute($node, 'style');

        return [
            'text' => $this->text($node),
            'href' => $this->href($node, false),
            'style' => in_array($style, self::STYLES, true) ? $style : 'primary',
        ];
    }

    public function toMarkdown(Node $node, array $children): string
    {
        $href = $this->href($node, true);

        return null === $href || '' === $this->text($node) ? '' : sprintf('[%s](%s)', MarkdownLines::escapeInline($this->text($node)), str_replace([' ', '(', ')'], ['%20', '%28', '%29'], $href));
    }

    private function text(Node $node): string
    {
        $text = $this->attribute($node, 'text');

        return is_string($text) ? trim($text) : '';
    }

    private function href(Node $node, bool $absolute): ?string
    {
        $target = $this->attribute($node, 'target');
        if ('url' === $target) {
            $href = $this->attribute($node, 'href');

            return is_string($href) && 1 === preg_match(LinkMark::HREF, $href) ? $href : null;
        }

        $code = $this->attribute($node, 'code');
        if (!is_string($code) || 1 !== preg_match(ProductNode::CODE, $code)) {
            return null;
        }

        if ('product' === $target) {
            $product = $this->productFinder->find($code);

            return null === $product ? null : $this->links->product($product, $absolute);
        }

        $taxon = 'taxon' === $target ? $this->productFinder->findTaxon($code) : null;

        return null === $taxon ? null : $this->links->taxon($taxon, $absolute);
    }

    /** @return list<string> */
    private function productCodes(Node $node): array
    {
        if ($this->getType() === $node->type) {
            $code = $this->attribute($node, 'code');

            return 'product' === $this->attribute($node, 'target') && is_string($code) && 1 === preg_match(ProductNode::CODE, $code) ? [$code] : [];
        }

        return array_merge([], ...array_map($this->productCodes(...), $node->children));
    }
}
