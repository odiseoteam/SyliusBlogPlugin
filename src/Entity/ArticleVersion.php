<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Entity;

use Sylius\Component\Core\Model\AdminUserInterface;

/** @phpstan-import-type Snapshot from ArticleVersionInterface */
class ArticleVersion implements ArticleVersionInterface
{
    protected ?int $id = null;

    protected ?ArticleInterface $article = null;

    /** @var Snapshot */
    protected array $snapshot = [
        'featured' => false,
        'commentsEnabled' => true,
        'mainCategory' => null,
        'categories' => [],
        'tags' => [],
        'authors' => [],
        'translations' => [],
    ];

    protected string $hash = '';

    /** @var list<string> */
    protected array $changes = [];

    protected ?AdminUserInterface $adminUser = null;

    protected \DateTimeInterface $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticle(): ?ArticleInterface
    {
        return $this->article;
    }

    public function setArticle(?ArticleInterface $article): void
    {
        $this->article = $article;
    }

    public function getSnapshot(): array
    {
        return $this->snapshot;
    }

    public function setSnapshot(array $snapshot): void
    {
        $this->snapshot = $snapshot;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function setHash(string $hash): void
    {
        $this->hash = $hash;
    }

    public function getChanges(): array
    {
        return $this->changes;
    }

    public function setChanges(array $changes): void
    {
        $this->changes = $changes;
    }

    public function getAdminUser(): ?AdminUserInterface
    {
        return $this->adminUser;
    }

    public function setAdminUser(?AdminUserInterface $adminUser): void
    {
        $this->adminUser = $adminUser;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }
}
