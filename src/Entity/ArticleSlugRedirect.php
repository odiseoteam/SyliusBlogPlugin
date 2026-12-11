<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Entity;

class ArticleSlugRedirect implements ArticleSlugRedirectInterface
{
    protected ?int $id = null;

    protected ?ArticleInterface $article = null;

    protected ?string $locale = null;

    protected ?string $slug = null;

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

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): void
    {
        $this->locale = $locale;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): void
    {
        $this->slug = $slug;
    }
}
