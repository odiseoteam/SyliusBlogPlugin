<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Extractor;

use Odiseo\SyliusBlogPlugin\Content\Document\Node;
use Odiseo\SyliusBlogPlugin\Content\Nodes\ProductNode;
use Odiseo\SyliusBlogPlugin\Content\Registry\ContentRegistry;

/**
 * The codes of the products and taxons a document shows: in product cards, grids and calls to action, in order
 * and without repeats. Nodes the blog does not know are skipped.
 */
final class EmbeddedProductsExtractor
{
    public function __construct(private readonly ContentRegistry $registry)
    {
    }

    /** @return list<string> */
    public function extract(Node $node): array
    {
        return array_values(array_unique($this->collect($node, 'product')));
    }

    /** @return list<string> */
    public function extractTaxons(Node $node): array
    {
        return array_values(array_unique($this->collect($node, 'taxon')));
    }

    /** @return list<string> */
    private function collect(Node $node, string $kind): array
    {
        if ('doc' !== $node->type && null === $this->registry->getNode($node->type)) {
            return [];
        }

        $attributes = $node->attributes;
        $codes = match (true) {
            'product' === $node->type && 'product' === $kind => [$attributes['code'] ?? null],
            'productGrid' === $node->type && 'product' === $kind => is_array($attributes['codes'] ?? null) ? array_values($attributes['codes']) : [],
            'productGrid' === $node->type && 'taxon' === $kind => [$attributes['taxon'] ?? null],
            'cta' === $node->type => ($attributes['target'] ?? null) === $kind ? [$attributes['code'] ?? null] : [],
            default => [],
        };

        /** @var list<string> $valid */
        $valid = array_values(array_filter($codes, static fn (mixed $code): bool => is_string($code) && 1 === preg_match(ProductNode::CODE, $code)));

        return array_merge($valid, ...array_map(fn (Node $child): array => $this->collect($child, $kind), $node->children));
    }
}
