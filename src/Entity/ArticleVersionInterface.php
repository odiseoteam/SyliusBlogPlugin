<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Entity;

use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Resource\Model\ResourceInterface;

/**
 * What an article held after one save: its texts in every language, its taxonomy and its authors.
 *
 * @phpstan-type Snapshot array{
 *     featured: bool,
 *     commentsEnabled: bool,
 *     mainCategory: string|null,
 *     categories: list<string>,
 *     tags: list<string>,
 *     authors: list<string>,
 *     translations: array<string, array<string, string|null>>,
 * }
 */
interface ArticleVersionInterface extends ResourceInterface
{
    public function getId(): ?int;

    public function getArticle(): ?ArticleInterface;

    public function setArticle(?ArticleInterface $article): void;

    /** @return Snapshot */
    public function getSnapshot(): array;

    /** @param Snapshot $snapshot */
    public function setSnapshot(array $snapshot): void;

    public function getHash(): string;

    public function setHash(string $hash): void;

    /** @return list<string> What changed since the previous version: `featured`, `categories` or `<locale>.<field>`. Empty for the first one. */
    public function getChanges(): array;

    /** @param list<string> $changes */
    public function setChanges(array $changes): void;

    /** The admin who saved it; null when it was saved without one, from a command or an import. */
    public function getAdminUser(): ?AdminUserInterface;

    public function setAdminUser(?AdminUserInterface $adminUser): void;

    public function getCreatedAt(): \DateTimeInterface;
}
