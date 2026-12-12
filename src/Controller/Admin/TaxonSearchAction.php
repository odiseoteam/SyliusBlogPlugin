<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Taxons for the editor: those whose code or name (in any language) contains `query`, or those with the codes
 * in `code[]`. Each one with its code and its name under its parents.
 */
final class TaxonSearchAction
{
    private const LIMIT = 20;

    /** @param class-string<TaxonInterface> $taxonClass */
    public function __construct(
        private readonly EntityManagerInterface $manager,
        private readonly string $taxonClass,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $builder = $this->manager->createQueryBuilder()
            ->select('taxon')
            ->distinct()
            ->from($this->taxonClass, 'taxon')
            ->leftJoin('taxon.translations', 'translation')
            ->orderBy('taxon.root')
            ->addOrderBy('taxon.left')
            ->setMaxResults(self::LIMIT)
        ;

        /** @var list<string> $codes */
        $codes = array_values(array_filter($request->query->all('code'), 'is_string'));
        $query = trim($request->query->getString('query'));
        if ([] !== $codes) {
            $builder->andWhere('taxon.code IN (:codes)')->setParameter('codes', $codes);
        } elseif ('' !== $query) {
            $builder
                // Lowercase both sides: LIKE is case sensitive in PostgreSQL.
                ->andWhere('LOWER(taxon.code) LIKE :query OR LOWER(translation.name) LIKE :query')
                ->setParameter('query', '%' . addcslashes(mb_strtolower($query), '%_\\') . '%')
            ;
        } else {
            return new JsonResponse([]);
        }

        /** @var list<TaxonInterface> $taxons */
        $taxons = $builder->getQuery()->getResult();

        return new JsonResponse(array_map(static fn (TaxonInterface $taxon): array => [
            'code' => $taxon->getCode(),
            'name' => $taxon->getFullname(' / ') ?? (string) $taxon->getCode(),
            'image' => null,
        ], $taxons));
    }
}
