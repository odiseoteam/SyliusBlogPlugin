<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Content;

use Odiseo\SyliusBlogPlugin\Content\Extractor\EmbeddedProductsExtractor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EmbeddedProductsExtractor::class)]
final class EmbeddedProductsExtractorTest extends TestCase
{
    public function testItListsTheProductsAndTaxonsInOrderWithoutRepeats(): void
    {
        $pipeline = new ContentPipeline();
        $document = $pipeline->parser->parse(json_encode(['type' => 'doc', 'content' => [
            ['type' => 'product', 'attrs' => ['code' => 'MUG']],
            ['type' => 'blockquote', 'content' => [['type' => 'product', 'attrs' => ['code' => 'BEANS']]]],
            ['type' => 'product', 'attrs' => ['code' => 'MUG']],
            ['type' => 'product', 'attrs' => ['code' => 'not a code']],
            ['type' => 'product'],
            ['type' => 'mystery', 'content' => [['type' => 'product', 'attrs' => ['code' => 'HIDDEN']]]],
            ['type' => 'productGrid', 'attrs' => ['codes' => ['CUP', 'MUG', '../etc']]],
            ['type' => 'productGrid', 'attrs' => ['taxon' => 'MUGS']],
            ['type' => 'cta', 'attrs' => ['text' => 'Buy', 'target' => 'product', 'code' => 'KETTLE']],
            ['type' => 'cta', 'attrs' => ['text' => 'Shop', 'target' => 'taxon', 'code' => 'TEAPOTS']],
            ['type' => 'cta', 'attrs' => ['text' => 'Read', 'target' => 'url', 'href' => '/guide', 'code' => 'IGNORED']],
        ]], \JSON_THROW_ON_ERROR));
        $extractor = new EmbeddedProductsExtractor($pipeline->registry);

        self::assertSame(['MUG', 'BEANS', 'CUP', 'KETTLE'], $extractor->extract($document));
        self::assertSame(['MUGS', 'TEAPOTS'], $extractor->extractTaxons($document));
    }
}
