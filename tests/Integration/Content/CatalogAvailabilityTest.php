<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\Content;

use Odiseo\SyliusBlogPlugin\Content\Product\CatalogAvailability;
use Sylius\Component\Core\Model\Product;
use Sylius\Component\Core\Model\Taxon;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class CatalogAvailabilityTest extends DatabaseTestCase
{
    public function testItTellsWhatTheShopOfTheChannelsLeavesOut(): void
    {
        $web = $this->channel('AVAILABILITY_WEB');
        $this->entityManager->flush();
        $mobile = $this->channel('AVAILABILITY_MOBILE');
        $this->product('AV_MUG', true)->addChannel($web);
        $this->product('AV_POT', true)->addChannel($web);
        $this->product('AV_OLD', false)->addChannel($web);
        $this->taxon('AV_MUGS', true);
        $this->taxon('AV_HIDDEN', false);
        $this->entityManager->flush();

        $content = (string) json_encode(['type' => 'doc', 'content' => [
            ['type' => 'product', 'attrs' => ['code' => 'AV_MUG']],
            ['type' => 'productGrid', 'attrs' => ['codes' => ['AV_OLD', 'AV_GONE']]],
            ['type' => 'productGrid', 'attrs' => ['taxon' => 'AV_MUGS']],
            ['type' => 'cta', 'attrs' => ['text' => 'Shop', 'target' => 'taxon', 'code' => 'AV_HIDDEN']],
        ]]);

        self::assertSame([
            ['kind' => 'product', 'code' => 'AV_MUG', 'name' => 'Av_mug', 'problem' => 'not_in_channel', 'channels' => ['AVAILABILITY_MOBILE']],
            ['kind' => 'product', 'code' => 'AV_OLD', 'name' => 'Av_old', 'problem' => 'disabled', 'channels' => []],
            ['kind' => 'product', 'code' => 'AV_GONE', 'name' => 'AV_GONE', 'problem' => 'missing', 'channels' => []],
            ['kind' => 'taxon', 'code' => 'AV_HIDDEN', 'name' => 'Av_hidden', 'problem' => 'disabled', 'channels' => []],
        ], $this->availability()->unavailable($content, [$web, $mobile]));
        self::assertSame([], $this->availability()->unavailable(null, [$web]));
    }

    private function availability(): CatalogAvailability
    {
        $availability = self::getContainer()->get('odiseo_blog.content.catalog_availability');
        self::assertInstanceOf(CatalogAvailability::class, $availability);

        return $availability;
    }

    private function product(string $code, bool $enabled): Product
    {
        $product = new Product();
        $product->setCurrentLocale('en_US');
        $product->setFallbackLocale('en_US');
        $product->setCode($code);
        $product->setName(ucfirst(strtolower($code)));
        $product->setSlug(strtolower($code));
        $product->setEnabled($enabled);
        $this->entityManager->persist($product);

        return $product;
    }

    private function taxon(string $code, bool $enabled): void
    {
        $taxon = new Taxon();
        $taxon->setCurrentLocale('en_US');
        $taxon->setFallbackLocale('en_US');
        $taxon->setCode($code);
        $taxon->setName(ucfirst(strtolower($code)));
        $taxon->setSlug(strtolower($code));
        $taxon->setEnabled($enabled);
        $this->entityManager->persist($taxon);
    }
}
