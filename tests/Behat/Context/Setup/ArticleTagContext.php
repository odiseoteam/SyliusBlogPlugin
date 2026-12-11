<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagInterface;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTagTranslationInterface;
use Sylius\Component\Product\Generator\SlugGeneratorInterface;
use Sylius\Resource\Factory\FactoryInterface;

final class ArticleTagContext implements Context
{
    /**
     * @param FactoryInterface<ArticleTagInterface> $tagFactory
     * @param FactoryInterface<ArticleTagTranslationInterface> $translationFactory
     */
    public function __construct(
        private readonly FactoryInterface $tagFactory,
        private readonly ObjectManager $manager,
        private readonly SlugGeneratorInterface $slugGenerator,
        private readonly FactoryInterface $translationFactory,
    ) {
    }

    #[Given('the :tag tag is called :name in :code')]
    public function theTagIsCalledIn(ArticleTagInterface $tag, string $name, string $code): void
    {
        $translation = $this->translationFactory->createNew();
        $translation->setLocale($code);
        $translation->setName($name);
        $translation->setSlug($this->slugGenerator->generate($name));
        $tag->addTranslation($translation);
        $this->manager->flush();
    }

    #[Given('the blog has a tag :name')]
    public function theBlogHasATag(string $name): void
    {
        $tag = $this->tagFactory->createNew();
        $tag->setCode(strtoupper(str_replace('-', '_', $this->slugGenerator->generate($name))));
        $tag->setName($name);
        $tag->setSlug($this->slugGenerator->generate($name));

        $this->manager->persist($tag);
        $this->manager->flush();
    }
}
