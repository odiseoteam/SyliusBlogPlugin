<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Preview;

use Odiseo\SyliusBlogPlugin\Configuration\BlogChannelConfigurationProviderInterface;
use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Entity\BlogChannelConfiguration;
use Odiseo\SyliusBlogPlugin\Preview\PreviewTargets;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Locale\Model\Locale;

#[CoversClass(PreviewTargets::class)]
final class PreviewTargetsTest extends TestCase
{
    public function testAnArticleIsPreviewedInTheLanguagesOfItsChannelsItIsWrittenIn(): void
    {
        $article = $this->article(['en_US', 'es_ES'], [$this->channel('WEB', ['en_US', 'es_ES', 'fr_FR']), $this->channel('FRANCE', ['fr_FR', 'en_US'])]);

        self::assertSame(['WEB en_US', 'WEB es_ES', 'FRANCE en_US'], $this->places($article));
    }

    public function testNotInADisabledChannelNorWhereTheBlogIsDisabled(): void
    {
        $disabled = $this->channel('CLOSED', ['en_US']);
        $disabled->disable();
        $article = $this->article(['en_US'], [$disabled, $this->channel('NO_BLOG', ['en_US']), $this->channel('WEB', ['en_US'])]);

        self::assertSame(['WEB en_US'], $this->places($article));
    }

    public function testAnArchivedArticleIsNotPreviewed(): void
    {
        $article = $this->article(['en_US'], [$this->channel('WEB', ['en_US'])]);
        $article->setState(ArticleInterface::STATE_ARCHIVED);

        self::assertSame([], $this->places($article));
    }

    public function testFindingAChannel(): void
    {
        $channel = $this->channel('WEB', ['en_US', 'es_ES']);
        $article = $this->article(['en_US'], [$channel]);

        self::assertSame($channel, $this->targets()->find($article, 'WEB', 'en_US'));
        self::assertNull($this->targets()->find($article, 'WEB', 'es_ES'));
        self::assertNull($this->targets()->find($article, 'OTHER', 'en_US'));
    }

    /** @return list<string> */
    private function places(Article $article): array
    {
        return array_map(
            static fn (array $target): string => $target['channel']->getCode() . ' ' . $target['locale'],
            $this->targets()->of($article),
        );
    }

    private function targets(): PreviewTargets
    {
        $provider = $this->createStub(BlogChannelConfigurationProviderInterface::class);
        $provider->method('getConfiguration')->willReturnCallback(static function (ChannelInterface $channel): BlogChannelConfiguration {
            $configuration = new BlogChannelConfiguration();
            $configuration->setEnabled('NO_BLOG' !== $channel->getCode());

            return $configuration;
        });

        return new PreviewTargets($provider);
    }

    /**
     * @param list<string> $localeCodes
     * @param list<Channel> $channels
     */
    private function article(array $localeCodes, array $channels): Article
    {
        $article = new Article();
        foreach ($localeCodes as $localeCode) {
            $article->setCurrentLocale($localeCode);
            $article->setFallbackLocale($localeCode);
            $article->setTitle('Post');
        }
        foreach ($channels as $channel) {
            $article->addChannel($channel);
        }

        return $article;
    }

    /** @param list<string> $localeCodes */
    private function channel(string $code, array $localeCodes): Channel
    {
        $channel = new Channel();
        $channel->setCode($code);
        $channel->enable();
        foreach ($localeCodes as $localeCode) {
            $locale = new Locale();
            $locale->setCode($localeCode);
            $channel->addLocale($locale);
        }

        return $channel;
    }
}
