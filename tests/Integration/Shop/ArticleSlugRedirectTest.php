<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\Shop;

use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleSlugRedirect;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class ArticleSlugRedirectTest extends DatabaseTestCase
{
    public function testAnArticleThatWasOutKeepsEachSlugItHad(): void
    {
        $article = $this->out('REDIRECT_POST', 'redirect-one');
        $this->move($article, 'redirect-two');
        $this->move($article, 'redirect-three');

        self::assertSame(['redirect-one' => 'REDIRECT_POST', 'redirect-two' => 'REDIRECT_POST'], $this->redirects());
    }

    public function testGoingBackToASlugDropsItsRedirect(): void
    {
        $article = $this->out('REDIRECT_POST', 'redirect-one');
        $this->move($article, 'redirect-two');
        $this->move($article, 'redirect-one');

        self::assertSame(['redirect-two' => 'REDIRECT_POST'], $this->redirects());
    }

    public function testASlugTwoArticlesHadLeadsToTheLastOne(): void
    {
        $first = $this->out('REDIRECT_FIRST', 'redirect-shared');
        $this->move($first, 'redirect-first');
        $second = $this->out('REDIRECT_SECOND', 'redirect-shared');
        self::assertSame(['redirect-shared' => 'REDIRECT_FIRST'], $this->redirects());

        $this->move($second, 'redirect-second');

        self::assertSame(['redirect-shared' => 'REDIRECT_SECOND'], $this->redirects());
    }

    public function testTwoArticlesCanSwapTheirSlugs(): void
    {
        $first = $this->out('REDIRECT_FIRST', 'redirect-one');
        $second = $this->out('REDIRECT_SECOND', 'redirect-two');
        $this->move($first, 'redirect-free');
        $this->move($second, 'redirect-one');
        $this->move($first, 'redirect-two');

        self::assertSame(
            ['redirect-free' => 'REDIRECT_FIRST', 'redirect-one' => 'REDIRECT_FIRST', 'redirect-two' => 'REDIRECT_SECOND'],
            $this->redirects(),
        );
    }

    public function testAnArticleReadersNeverSawKeepsNone(): void
    {
        $draft = $this->article('REDIRECT_DRAFT', 'redirect-draft');
        $scheduled = $this->article('REDIRECT_SCHEDULED', 'redirect-scheduled');
        $scheduled->setPublishedAt(new \DateTime('+1 week'));
        $this->entityManager->persist($draft);
        $this->entityManager->persist($scheduled);
        $this->entityManager->flush();

        $this->move($draft, 'redirect-draft-moved');
        $this->move($scheduled, 'redirect-scheduled-moved');

        self::assertSame([], $this->redirects());
    }

    public function testADraftPublishedWithAnotherSlugInTheSameSaveKeepsNone(): void
    {
        $draft = $this->article('REDIRECT_DRAFT', 'redirect-draft');
        $this->entityManager->persist($draft);
        $this->entityManager->flush();

        $draft->setPublishedAt(new \DateTime('-1 minute'));
        $this->move($draft, 'redirect-draft-moved');

        self::assertSame([], $this->redirects());
    }

    public function testChangingSomethingElseKeepsNone(): void
    {
        $article = $this->out('REDIRECT_POST', 'redirect-one');
        $article->setTitle('Another title');
        $this->entityManager->flush();

        self::assertSame([], $this->redirects());
    }

    public function testDeletingAnArticleDeletesItsRedirects(): void
    {
        $article = $this->out('REDIRECT_POST', 'redirect-one');
        $this->move($article, 'redirect-two');

        $this->entityManager->remove($article);
        $this->entityManager->flush();

        self::assertSame([], $this->redirects());
    }

    private function out(string $code, string $slug): Article
    {
        $article = $this->article($code, $slug);
        $article->setPublishedAt(new \DateTime('-1 day'));
        $this->entityManager->persist($article);
        $this->entityManager->flush();

        return $article;
    }

    private function move(Article $article, string $slug): void
    {
        $article->setSlug($slug);
        $this->entityManager->flush();
    }

    /** @return array<string, string> The code of the article each slug leads to. */
    private function redirects(): array
    {
        /** @var list<array{slug: string, code: string}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('redirect.slug', 'article.code')
            ->from(ArticleSlugRedirect::class, 'redirect')
            ->innerJoin('redirect.article', 'article')
            ->andWhere('redirect.locale = :locale')
            ->andWhere('redirect.slug LIKE :slug')
            ->setParameter('locale', 'en_US')
            ->setParameter('slug', 'redirect-%')
            ->getQuery()
            ->getArrayResult()
        ;
        $redirects = array_column($rows, 'code', 'slug');
        ksort($redirects);

        return $redirects;
    }
}
