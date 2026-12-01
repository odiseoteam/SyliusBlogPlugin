<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Integration\History;

use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslation;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersion;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Odiseo\SyliusBlogPlugin\History\ArticleVersionRestorer;
use Odiseo\SyliusBlogPlugin\Repository\ArticleVersionRepositoryInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Tests\Odiseo\SyliusBlogPlugin\Integration\DatabaseTestCase;

final class ArticleHistoryTest extends DatabaseTestCase
{
    public function testSavingAnArticleKeepsItsFirstVersion(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));

        $versions = $this->versions($article);
        self::assertCount(1, $versions);
        self::assertSame([], $versions[0]->getChanges());
        self::assertNull($versions[0]->getAdminUser());
        self::assertSame('History-post', $versions[0]->getSnapshot()['translations']['en_US']['title']);
    }

    public function testSavingWithoutAChangeKeepsNoVersion(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));
        $article->setTitle('History-post');
        $this->entityManager->flush();

        self::assertCount(1, $this->versions($article));
    }

    public function testAChangeKeepsWhatChangedAndWhoSavedIt(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));
        $admin = $this->adminUser('editor');
        $this->tokenStorage()->setToken(new UsernamePasswordToken($admin, 'admin', ['ROLE_ADMINISTRATION_ACCESS']));

        $article->setTitle('A new title');
        $article->addTag($tag = $this->tag('coffee'));
        $this->entityManager->persist($tag);
        $this->entityManager->flush();

        $latest = $this->versions($article)[0];
        self::assertSame(['tags', 'en_US.title'], $latest->getChanges());
        self::assertSame($admin, $latest->getAdminUser());
    }

    public function testATranslationSavedAloneKeepsAVersionOfItsArticle(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));

        $translation = $article->getTranslation('en_US');
        self::assertInstanceOf(ArticleTranslation::class, $translation);
        $translation->setExcerpt('Short.');
        $this->entityManager->flush();

        self::assertSame(['en_US.excerpt'], $this->versions($article)[0]->getChanges());
    }

    public function testDeletingAnArticleDeletesItsHistory(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));
        $id = $article->getId();

        $this->entityManager->remove($article);
        $this->entityManager->flush();

        self::assertSame(0, $this->entityManager->getRepository(ArticleVersion::class)->count(['article' => $id]));
    }

    public function testOnlyTheNewestVersionsAreKeptPastTheLimit(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));
        foreach (['Second', 'Third', 'Fourth'] as $title) {
            $article->setTitle($title);
            $this->entityManager->flush();
        }

        $this->repository()->removeOldest($article, 2);

        self::assertSame(
            ['Fourth', 'Third'],
            array_map(static fn (ArticleVersionInterface $version): ?string => $version->getSnapshot()['translations']['en_US']['title'], $this->versions($article)),
        );
    }

    public function testRestoringAVersionBringsItBackAsANewVersion(): void
    {
        $article = $this->article('HISTORY_POST', 'history-post');
        $article->setFeatured(true);
        $article->addTag($kept = $this->tag('kept'));
        $article->addTag($deleted = $this->tag('deleted'));
        $this->entityManager->persist($kept);
        $this->entityManager->persist($deleted);
        $this->save($article);
        $first = $this->versions($article)[0];

        $article->setTitle('Rewritten');
        $article->setFeatured(false);
        $article->removeTag($deleted);
        $spanish = new ArticleTranslation();
        $spanish->setLocale('es_ES');
        $spanish->setTitle('Reescrito');
        $spanish->setSlug('reescrito');
        $article->addTranslation($spanish);
        $this->entityManager->flush();
        $this->entityManager->remove($deleted);
        $this->entityManager->flush();

        self::assertSame(['deleted'], $this->restorer()->restore($first));
        $this->entityManager->flush();

        $article = $this->reload(Article::class, $article->getId());
        self::assertSame('History-post', $article->getTranslation('en_US')->getTitle());
        self::assertTrue($article->isFeatured());
        self::assertSame(['en_US'], $article->getTranslations()->getKeys());
        self::assertSame(['kept'], array_values(array_map(static fn ($tag): ?string => $tag->getCode(), $article->getTags()->toArray())));

        $versions = $this->versions($article);
        self::assertCount(3, $versions);
        self::assertSame(['featured', 'en_US.title', 'es_ES.title', 'es_ES.slug'], $versions[0]->getChanges());
    }

    public function testTheNeighboursOfAVersionAreTheOnesSavedRightBeforeAndAfter(): void
    {
        $article = $this->save($this->article('HISTORY_POST', 'history-post'));
        foreach (['Second', 'Third'] as $title) {
            $article->setTitle($title);
            $this->entityManager->flush();
        }
        [$third, $second, $first] = $this->versions($article);

        self::assertSame($first, $this->repository()->findPrevious($second));
        self::assertSame($third, $this->repository()->findNext($second));
        self::assertNull($this->repository()->findPrevious($first));
        self::assertNull($this->repository()->findNext($third));
        self::assertSame($third, $this->repository()->findLatest($article));
    }

    private function save(Article $article): Article
    {
        $this->entityManager->persist($article);
        $this->entityManager->flush();

        return $article;
    }

    /** @return list<ArticleVersionInterface> Newest first. */
    private function versions(Article $article): array
    {
        /** @var list<ArticleVersionInterface> $versions */
        $versions = $this->repository()->createListQueryBuilder((int) $article->getId())->getQuery()->getResult();

        return $versions;
    }

    /** @return ArticleVersionRepositoryInterface<ArticleVersionInterface> */
    private function repository(): ArticleVersionRepositoryInterface
    {
        $repository = self::getContainer()->get('odiseo_blog.repository.article_version');
        self::assertInstanceOf(ArticleVersionRepositoryInterface::class, $repository);

        return $repository;
    }

    private function restorer(): ArticleVersionRestorer
    {
        $container = self::getContainer();
        $translationFactory = $container->get('odiseo_blog.factory.article_translation');
        $categoryRepository = $container->get('odiseo_blog.repository.article_category');
        $tagRepository = $container->get('odiseo_blog.repository.article_tag');
        $authorRepository = $container->get('odiseo_blog.repository.author');
        self::assertInstanceOf(FactoryInterface::class, $translationFactory);
        self::assertInstanceOf(RepositoryInterface::class, $categoryRepository);
        self::assertInstanceOf(RepositoryInterface::class, $tagRepository);
        self::assertInstanceOf(RepositoryInterface::class, $authorRepository);

        /** @phpstan-ignore argument.type, argument.type, argument.type, argument.type */
        return new ArticleVersionRestorer($translationFactory, $categoryRepository, $tagRepository, $authorRepository);
    }

    private function tokenStorage(): TokenStorageInterface
    {
        $tokenStorage = self::getContainer()->get('security.token_storage');
        self::assertInstanceOf(TokenStorageInterface::class, $tokenStorage);

        return $tokenStorage;
    }
}
