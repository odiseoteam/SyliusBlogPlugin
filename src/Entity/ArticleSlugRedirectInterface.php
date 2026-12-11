<?php

declare(strict_types=1);

namespace Odiseo\SyliusBlogPlugin\Entity;

use Sylius\Resource\Model\ResourceInterface;

/** A slug an article had in a language when readers could see it: it leads to the one it has now. */
interface ArticleSlugRedirectInterface extends ResourceInterface
{
    public function getId(): ?int;

    public function getArticle(): ?ArticleInterface;

    public function setArticle(?ArticleInterface $article): void;

    public function getLocale(): ?string;

    public function setLocale(?string $locale): void;

    public function getSlug(): ?string;

    public function setSlug(?string $slug): void;
}
