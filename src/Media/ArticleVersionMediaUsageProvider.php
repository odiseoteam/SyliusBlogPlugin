<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Media;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusBlogPlugin\Content\Document\DocumentParser;
use Odiseo\SyliusBlogPlugin\Content\Extractor\EmbeddedMediaExtractor;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;

/** The files shown in the versions of the articles, so restoring one never loses an image. */
final class ArticleVersionMediaUsageProvider implements MediaUsageProviderInterface
{
    /** @param class-string<ArticleVersionInterface> $versionClass */
    public function __construct(
        private readonly EntityManagerInterface $manager,
        private readonly DocumentParser $parser,
        private readonly EmbeddedMediaExtractor $extractor,
        private readonly string $versionClass,
    ) {
    }

    public function getUsedPaths(): iterable
    {
        /** @var iterable<array{snapshot: array{translations?: array<string, array{content?: string|null}>}}> $rows */
        $rows = $this->manager->createQueryBuilder()
            ->select('version.snapshot')
            ->from($this->versionClass, 'version')
            ->getQuery()
            ->toIterable()
        ;

        foreach ($rows as $row) {
            foreach ($row['snapshot']['translations'] ?? [] as $translation) {
                $content = $translation['content'] ?? null;
                if (null !== $content) {
                    yield from $this->extractor->extract($this->parser->parse($content));
                }
            }
        }
    }
}
