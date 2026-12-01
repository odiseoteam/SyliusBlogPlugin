<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Doctrine\Persistence\ObjectManager;
use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\BlogChannelConfigurationInterface;
use Sylius\Component\Core\Model\ChannelInterface;

final class BlogConfigurationContext implements Context
{
    public function __construct(
        private readonly BlogChannelConfigurationProviderInterface $configurationProvider,
        private readonly ObjectManager $manager,
    ) {
    }

    #[Given('the blog of the :channel channel lists :postsPerPage articles per page')]
    public function theBlogOfTheChannelListsArticlesPerPage(ChannelInterface $channel, int $postsPerPage): void
    {
        $configuration = $this->configurationProvider->getConfiguration($channel);
        $configuration->setPostsPerPage($postsPerPage);

        $this->save($configuration);
    }

    #[Given('the blog of the :channel channel is disabled')]
    public function theBlogOfTheChannelIsDisabled(ChannelInterface $channel): void
    {
        $configuration = $this->configurationProvider->getConfiguration($channel);
        $configuration->disable();

        $this->save($configuration);
    }

    #[Given('the blog of the :channel channel is described as :description')]
    public function theBlogOfTheChannelIsDescribedAs(ChannelInterface $channel, string $description): void
    {
        $configuration = $this->configurationProvider->getConfiguration($channel);
        $configuration->setCurrentLocale('en_US');
        $configuration->setFallbackLocale('en_US');
        $configuration->setDescription($description);

        $this->save($configuration);
    }

    private function save(BlogChannelConfigurationInterface $configuration): void
    {
        $this->manager->persist($configuration);
        $this->manager->flush();
    }
}
