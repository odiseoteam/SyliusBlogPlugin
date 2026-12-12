<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Content\Product;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusBlogPlugin\Content\Document\DocumentParser;
use Odiseo\SyliusBlogPlugin\Content\Extractor\EmbeddedProductsExtractor;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;

/**
 * What a content shows of the catalog that the shop leaves out: products and taxons that don't exist or are
 * disabled, and products missing from a channel of the article.
 *
 * @phpstan-type Unavailable array{kind: 'product'|'taxon', code: string, name: string, problem: 'missing'|'disabled'|'not_in_channel', channels: list<string>}
 */
final class CatalogAvailability
{
    /**
     * @param class-string<ProductInterface> $productClass
     * @param class-string<TaxonInterface> $taxonClass
     */
    public function __construct(
        private readonly DocumentParser $parser,
        private readonly EmbeddedProductsExtractor $extractor,
        private readonly EntityManagerInterface $manager,
        private readonly string $productClass,
        private readonly string $taxonClass,
    ) {
    }

    /**
     * @param iterable<ChannelInterface> $channels
     *
     * @return list<Unavailable>
     */
    public function unavailable(?string $content, iterable $channels): array
    {
        $document = $this->parser->parse($content);

        return [
            ...$this->products($this->extractor->extract($document), $channels),
            ...$this->taxons($this->extractor->extractTaxons($document)),
        ];
    }

    /**
     * @param list<string> $codes
     * @param iterable<ChannelInterface> $channels
     *
     * @return list<Unavailable>
     */
    private function products(array $codes, iterable $channels): array
    {
        if ([] === $codes) {
            return [];
        }

        /** @var array<string, ProductInterface> $products */
        $products = [];
        foreach ($this->manager->getRepository($this->productClass)->findBy(['code' => $codes]) as $product) {
            $products[(string) $product->getCode()] = $product;
        }

        $unavailable = [];
        foreach ($codes as $code) {
            $product = $products[$code] ?? null;
            if (null === $product) {
                $unavailable[] = ['kind' => 'product', 'code' => $code, 'name' => $code, 'problem' => 'missing', 'channels' => []];

                continue;
            }

            $name = $product->getName() ?? $code;
            if (!$product->isEnabled()) {
                $unavailable[] = ['kind' => 'product', 'code' => $code, 'name' => $name, 'problem' => 'disabled', 'channels' => []];

                continue;
            }

            $missing = [];
            foreach ($channels as $channel) {
                if (!$product->hasChannel($channel)) {
                    $missing[] = $channel->getName() ?? (string) $channel->getCode();
                }
            }
            if ([] !== $missing) {
                $unavailable[] = ['kind' => 'product', 'code' => $code, 'name' => $name, 'problem' => 'not_in_channel', 'channels' => $missing];
            }
        }

        return $unavailable;
    }

    /**
     * @param list<string> $codes
     *
     * @return list<Unavailable>
     */
    private function taxons(array $codes): array
    {
        if ([] === $codes) {
            return [];
        }

        /** @var array<string, TaxonInterface> $taxons */
        $taxons = [];
        foreach ($this->manager->getRepository($this->taxonClass)->findBy(['code' => $codes]) as $taxon) {
            $taxons[(string) $taxon->getCode()] = $taxon;
        }

        $unavailable = [];
        foreach ($codes as $code) {
            $taxon = $taxons[$code] ?? null;
            if (null === $taxon || !$taxon->isEnabled()) {
                $unavailable[] = ['kind' => 'taxon', 'code' => $code, 'name' => $taxon?->getName() ?? $code, 'problem' => null === $taxon ? 'missing' : 'disabled', 'channels' => []];
            }
        }

        return $unavailable;
    }
}
