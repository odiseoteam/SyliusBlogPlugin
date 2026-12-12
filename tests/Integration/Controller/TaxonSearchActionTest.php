<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\Controller;

use Odiseo\SyliusBlogPlugin\Controller\Admin\TaxonSearchAction;
use Sylius\Component\Core\Model\Taxon;
use Symfony\Component\HttpFoundation\Request;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class TaxonSearchActionTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $kitchen = $this->taxon('SEARCH_KITCHEN', ['en_US' => 'Kitchen']);
        $this->taxon('SEARCH_MUGS', ['en_US' => 'Mugs'], $kitchen);
        $this->taxon('SEARCH_100%', ['en_US' => 'Beans', 'es_AR' => 'Granos']);
        $this->entityManager->flush();
    }

    public function testItSearchesByCodeOrByTheNameInAnyLanguage(): void
    {
        self::assertSame(['SEARCH_100%'], $this->codes(['query' => 'granos']));
        self::assertSame(['SEARCH_KITCHEN', 'SEARCH_MUGS', 'SEARCH_100%'], $this->codes(['query' => 'search_']));
        self::assertSame(['SEARCH_100%'], $this->codes(['query' => 'search_100%']));
    }

    public function testItDescribesTaxonsByCodeUnderTheirParents(): void
    {
        self::assertSame([['code' => 'SEARCH_MUGS', 'name' => 'Kitchen / Mugs', 'image' => null]], $this->search(['code' => ['SEARCH_MUGS', 'GONE']]));
        self::assertSame([], $this->search(['query' => ' ']));
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<string>
     */
    private function codes(array $query): array
    {
        return array_column($this->search($query), 'code');
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<array{code: string, name: string, image: null}>
     */
    private function search(array $query): array
    {
        $action = self::getContainer()->get('odiseo_blog.controller.admin.taxon_search');
        self::assertInstanceOf(TaxonSearchAction::class, $action);

        /** @var list<array{code: string, name: string, image: null}> $taxons */
        $taxons = json_decode((string) $action(new Request($query))->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $taxons;
    }

    /** @param array<string, string> $names */
    private function taxon(string $code, array $names, ?Taxon $parent = null): Taxon
    {
        $taxon = new Taxon();
        $taxon->setCode($code);
        $taxon->setParent($parent);
        foreach ($names as $locale => $name) {
            $taxon->setCurrentLocale($locale);
            $taxon->setFallbackLocale('en_US');
            $taxon->setName($name);
            $taxon->setSlug(strtolower($code) . '-' . $locale);
        }
        $taxon->setCurrentLocale('en_US');
        $this->entityManager->persist($taxon);

        return $taxon;
    }
}
