<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Nodes;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;
use Odiseo\SyliusBlogPlugin\Content\Product\CatalogLinks;
use Odiseo\SyliusBlogPlugin\Content\Product\ProductFinderInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Products of the catalog drawn with the product card of the shop, in a grid or a carousel: the ones chosen,
 * in their order, or the first ones of a taxon. Those not in the channel are left out.
 */
final class ProductGridNode extends AbstractContentNode implements PreloadingNodeInterface
{
    public const LAYOUTS = ['grid', 'carousel'];

    public const MAX_PRODUCTS = 12;

    public function __construct(
        private readonly ProductFinderInterface $productFinder,
        private readonly CatalogLinks $links,
        private readonly string $cardTemplate = ProductNode::CARD_TEMPLATE,
    ) {
    }

    public function getType(): string
    {
        return 'productGrid';
    }

    public function getAttributes(): array
    {
        return ['codes' => [], 'taxon' => null, 'limit' => 4, 'layout' => 'grid'];
    }

    public function getConstraints(): array
    {
        return [
            'codes' => [
                new Assert\Type('array'),
                new Assert\Count(max: self::MAX_PRODUCTS),
                new Assert\All([new Assert\NotBlank(), new Assert\Type('string'), new Assert\Regex(ProductNode::CODE)]),
            ],
            'taxon' => [new Assert\Type('string'), new Assert\Regex(ProductNode::CODE)],
            'limit' => [new Assert\Type('integer'), new Assert\Range(min: 1, max: self::MAX_PRODUCTS)],
            'layout' => new Assert\Choice(choices: self::LAYOUTS),
        ];
    }

    public function preload(Node $document): void
    {
        $codes = $this->chosenCodes($document);
        if ([] !== $codes) {
            $this->productFinder->preload(array_values(array_unique($codes)));
        }
    }

    public function getVariables(Node $node): array
    {
        $layout = $this->attribute($node, 'layout');

        return [
            'products' => $this->products($node),
            'layout' => in_array($layout, self::LAYOUTS, true) ? $layout : 'grid',
            'card_template' => $this->cardTemplate,
        ];
    }

    public function toMarkdown(Node $node, array $children): string
    {
        $lines = array_filter(array_map($this->links->markdown(...), $this->products($node)));

        return implode("\n", array_map(static fn (string $line): string => '- ' . $line, $lines));
    }

    /** @return list<ProductInterface> */
    private function products(Node $node): array
    {
        $codes = $this->codes($node);
        if ([] !== $codes) {
            return array_values(array_filter(array_map($this->productFinder->find(...), $codes)));
        }

        $taxon = $this->attribute($node, 'taxon');
        $limit = $this->attribute($node, 'limit');
        if (!is_string($taxon) || 1 !== preg_match(ProductNode::CODE, $taxon)) {
            return [];
        }

        return $this->productFinder->inTaxon($taxon, is_int($limit) ? max(1, min($limit, self::MAX_PRODUCTS)) : 4);
    }

    /** @return list<string> */
    private function codes(Node $node): array
    {
        $codes = $this->attribute($node, 'codes');
        if (!is_array($codes)) {
            return [];
        }

        /** @var list<string> $valid */
        $valid = array_values(array_filter($codes, static fn (mixed $code): bool => is_string($code) && 1 === preg_match(ProductNode::CODE, $code)));

        return array_slice($valid, 0, self::MAX_PRODUCTS);
    }

    /** @return list<string> */
    private function chosenCodes(Node $node): array
    {
        if ($this->getType() === $node->type) {
            return $this->codes($node);
        }

        return array_merge([], ...array_map($this->chosenCodes(...), $node->children));
    }
}
