<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\DependencyInjection;

use Odiseo\SyliusBlogPlugin\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

#[CoversClass(Configuration::class)]
final class ConfigurationTest extends TestCase
{
    public function testTheBlogIsEnabledWithNineArticlesPerPageByDefault(): void
    {
        self::assertSame(
            ['enabled' => true, 'posts_per_page' => 9],
            $this->process([])['channel_defaults'],
        );
    }

    public function testTheDefaultsCanBeChanged(): void
    {
        self::assertSame(
            ['enabled' => false, 'posts_per_page' => 12],
            $this->process([['channel_defaults' => ['enabled' => false, 'posts_per_page' => 12]]])['channel_defaults'],
        );
    }

    public function testAuthorsCanLinkToEightNetworksByDefault(): void
    {
        self::assertSame(
            ['x', 'linkedin', 'facebook', 'instagram', 'youtube', 'tiktok', 'github', 'website'],
            $this->process([])['social_networks'],
        );
    }

    public function testAPreviewIsSharedForADayAWeekOrAMonthByDefault(): void
    {
        self::assertSame(['share_days' => [1, 7, 30], 'default_share_days' => 7], $this->process([])['preview']);
    }

    public function testTheDaysAPreviewIsSharedForCanBeReplaced(): void
    {
        $preview = ['share_days' => [2, 14], 'default_share_days' => 14];

        self::assertSame($preview, $this->process([['preview' => $preview]])['preview']);
    }

    public function testTheDaysPickedAtFirstAreOneOfTheOptions(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"default_share_days" must be one of "share_days"');

        $this->process([['preview' => ['share_days' => [1, 30]]]]);
    }

    public function testThreeFeaturedArticlesAreShownApartByDefault(): void
    {
        self::assertSame(3, $this->process([])['featured_articles']);
        self::assertSame(0, $this->process([['featured_articles' => 0]])['featured_articles']);
    }

    public function testNoMoreThanTwelveFeaturedArticlesAreShownApart(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['featured_articles' => 13]]);
    }

    public function testTheNetworksCanBeReplaced(): void
    {
        self::assertSame(
            ['mastodon'],
            $this->process([['social_networks' => ['mastodon']]])['social_networks'],
        );
    }

    public function testTheContentHasLimitsTrustsYouTubeAndVimeoIsReadAt200WordsPerMinuteAndKeepsUploadsForAWeek(): void
    {
        self::assertSame(
            ['max_size' => 1048576, 'max_depth' => 20, 'iframe_hosts' => ['www.youtube-nocookie.com', 'player.vimeo.com'], 'words_per_minute' => 200, 'product_card_template' => '@SyliusShop/product/common/card.html.twig', 'media' => ['prune_after_days' => 7]],
            $this->process([])['content'],
        );
    }

    public function testTheLimitsOfTheContentCanBeChanged(): void
    {
        self::assertSame(
            ['max_size' => 2048, 'max_depth' => 8, 'iframe_hosts' => ['maps.example.com'], 'words_per_minute' => 250, 'product_card_template' => 'shop/product/blog_card.html.twig', 'media' => ['prune_after_days' => 1]],
            $this->process([['content' => ['max_size' => 2048, 'max_depth' => 8, 'iframe_hosts' => ['maps.example.com'], 'words_per_minute' => 250, 'product_card_template' => 'shop/product/blog_card.html.twig', 'media' => ['prune_after_days' => 1]]]])['content'],
        );
    }

    public function testAContentHasAtLeastTwoLevels(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['content' => ['max_depth' => 1]]]);
    }

    public function testAContentHasAtMostAHundredLevels(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['content' => ['max_depth' => 101]]]);
    }

    public function testTheReadingSpeedIsAtLeastOneWordPerMinute(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['content' => ['words_per_minute' => 0]]]);
    }

    public function testAPageHasAtLeastOneArticle(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['channel_defaults' => ['posts_per_page' => 0]]]);
    }

    public function testFiftyVersionsAreKeptPerArticleByDefault(): void
    {
        self::assertSame(['max_versions' => 50], $this->process([])['history']);
        self::assertSame(['max_versions' => 5], $this->process([['history' => ['max_versions' => 5]]])['history']);
    }

    public function testAtLeastOneVersionIsKept(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['history' => ['max_versions' => 0]]]);
    }

    /**
     * @param array<array<string, mixed>> $configs
     *
     * @return array<string, mixed>
     */
    private function process(array $configs): array
    {
        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), $configs);

        return $config;
    }
}
