<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Product;

use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;

/** Finds the product a product node shows. */
interface ProductFinderInterface
{
    /** The enabled product of the current channel with this code, or null. */
    public function find(string $code): ?ProductInterface;

    /**
     * Loads these products at once, so finding them later needs no queries.
     *
     * @param list<string> $codes
     */
    public function preload(array $codes): void;

    /**
     * The first enabled products of the current channel in the taxon, in their order there.
     *
     * @return list<ProductInterface>
     */
    public function inTaxon(string $taxonCode, int $limit): array;

    /** The enabled taxon with this code, or null. */
    public function findTaxon(string $code): ?TaxonInterface;
}
