<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Content;

use Odiseo\SyliusBlogPlugin\Content\Document\DocumentParser;
use Odiseo\SyliusBlogPlugin\Content\Document\Node;
use Odiseo\SyliusBlogPlugin\Content\Nodes\ParagraphNode;
use Odiseo\SyliusBlogPlugin\Content\Nodes\ProductGridNode;
use Odiseo\SyliusBlogPlugin\Content\Nodes\ProductNode;
use Odiseo\SyliusBlogPlugin\Content\Product\CatalogLinks;
use Odiseo\SyliusBlogPlugin\Content\Product\ProductFinderInterface;
use Odiseo\SyliusBlogPlugin\Content\Product\ProductPriceInterface;
use Odiseo\SyliusBlogPlugin\Content\Registry\ContentRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[CoversClass(ProductNode::class)]
#[CoversClass(ProductGridNode::class)]
#[CoversClass(ContentRegistry::class)]
final class ProductNodeTest extends TestCase
{
    public function testTheProductsOfADocumentAreLoadedAtOnceBeforeItIsDrawn(): void
    {
        $finder = new class() implements ProductFinderInterface {
            /** @var list<list<string>> */
            public array $preloaded = [];

            public function find(string $code): ?ProductInterface
            {
                return null;
            }

            public function preload(array $codes): void
            {
                $this->preloaded[] = $codes;
            }

            public function inTaxon(string $taxonCode, int $limit): array
            {
                return [];
            }

            public function findTaxon(string $code): ?TaxonInterface
            {
                return null;
            }
        };
        $registry = new ContentRegistry([new ParagraphNode(), new ProductNode($finder, new CatalogLinks($this->createStub(UrlGeneratorInterface::class), $this->createStub(ProductPriceInterface::class)))], []);

        $registry->preload((new DocumentParser())->parse(json_encode(['type' => 'doc', 'content' => [
            ['type' => 'product', 'attrs' => ['code' => 'MUG']],
            ['type' => 'blockquote', 'content' => [['type' => 'product', 'attrs' => ['code' => 'BEANS']]]],
            ['type' => 'product', 'attrs' => ['code' => 'MUG']],
            ['type' => 'product', 'attrs' => ['code' => '../etc']],
        ]], \JSON_THROW_ON_ERROR)));
        $registry->preload((new DocumentParser())->parse('{"type":"doc","content":[{"type":"paragraph"}]}'));

        self::assertSame([['MUG', 'BEANS']], $finder->preloaded);
    }

    public function testProductsAndGridsAreDrawnWithTheCardOfTheShop(): void
    {
        $finder = $this->createStub(ProductFinderInterface::class);
        $finder->method('inTaxon')->willReturn([]);
        $links = new CatalogLinks($this->createStub(UrlGeneratorInterface::class), $this->createStub(ProductPriceInterface::class));
        $product = new Node('product', ['code' => 'MUG']);
        $grid = new Node('productGrid', ['codes' => ['MUG']]);

        self::assertSame('@SyliusShop/product/common/card.html.twig', (new ProductNode($finder, $links))->getVariables($product)['card_template']);
        self::assertSame('@SyliusShop/product/common/card.html.twig', (new ProductGridNode($finder, $links))->getVariables($grid)['card_template']);
        self::assertSame('shop/product/blog_card.html.twig', (new ProductNode($finder, $links, 'shop/product/blog_card.html.twig'))->getVariables($product)['card_template']);
        self::assertSame('shop/product/blog_card.html.twig', (new ProductGridNode($finder, $links, 'shop/product/blog_card.html.twig'))->getVariables($grid)['card_template']);
    }
}
