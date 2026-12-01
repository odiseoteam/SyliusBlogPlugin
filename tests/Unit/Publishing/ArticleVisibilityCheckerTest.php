<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\Publishing;

use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleInterface;
use Odiseo\SyliusBlogPlugin\Publishing\ArticleVisibilityChecker;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Channel;
use Symfony\Component\Clock\MockClock;

#[CoversClass(ArticleVisibilityChecker::class)]
final class ArticleVisibilityCheckerTest extends TestCase
{
    private ArticleVisibilityChecker $checker;

    private Channel $channel;

    protected function setUp(): void
    {
        $this->checker = new ArticleVisibilityChecker(new MockClock('2026-06-15 09:00'));
        $this->channel = new Channel();
        $this->channel->setCode('WEB');
    }

    public function testAPublishedArticleIsSeenFromItsPublicationDate(): void
    {
        self::assertTrue($this->checker->isVisible($this->article('2026-06-15 09:00'), $this->channel, 'en_US'));
        self::assertFalse($this->checker->isVisible($this->article('2026-06-15 09:01'), $this->channel, 'en_US'));
    }

    public function testDraftsAndArchivedArticlesAreNotSeen(): void
    {
        $draft = $this->article('2026-06-01 10:00');
        $draft->setState(ArticleInterface::STATE_DRAFT);
        $archived = $this->article('2026-06-01 10:00');
        $archived->setState(ArticleInterface::STATE_ARCHIVED);

        self::assertFalse($this->checker->isVisible($draft, $this->channel, 'en_US'));
        self::assertFalse($this->checker->isVisible($archived, $this->channel, 'en_US'));
    }

    public function testAnArticleIsSeenOnlyInItsChannelsAndLanguages(): void
    {
        $other = new Channel();
        $other->setCode('MOBILE');

        self::assertFalse($this->checker->isVisible($this->article('2026-06-01 10:00'), $other, 'en_US'));
        self::assertFalse($this->checker->isVisible($this->article('2026-06-01 10:00'), $this->channel, 'es_ES'));
    }

    public function testAPublishedArticleWithItsDateToComeIsScheduled(): void
    {
        self::assertTrue($this->checker->isScheduled($this->article('2026-06-16 09:00')));
        self::assertFalse($this->checker->isScheduled($this->article('2026-06-14 09:00')));

        $draft = $this->article('2026-06-16 09:00');
        $draft->setState(ArticleInterface::STATE_DRAFT);
        self::assertFalse($this->checker->isScheduled($draft));
    }

    private function article(string $publishedAt): Article
    {
        $article = new Article();
        $article->setCurrentLocale('en_US');
        $article->setFallbackLocale('en_US');
        $article->setTitle('Guide');
        $article->setState(ArticleInterface::STATE_PUBLISHED);
        $article->setPublishedAt(new \DateTime($publishedAt));
        $article->addChannel($this->channel);

        return $article;
    }
}
