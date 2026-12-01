<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusBlogPlugin\Unit\History;

use Odiseo\SyliusBlogPlugin\Entity\Article;
use Odiseo\SyliusBlogPlugin\Entity\ArticleCategory;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTag;
use Odiseo\SyliusBlogPlugin\Entity\ArticleTranslation;
use Odiseo\SyliusBlogPlugin\Entity\ArticleVersionInterface;
use Odiseo\SyliusBlogPlugin\Entity\Author;
use Odiseo\SyliusBlogPlugin\History\ArticleSnapshotter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** @phpstan-import-type Snapshot from ArticleVersionInterface */
#[CoversClass(ArticleSnapshotter::class)]
final class ArticleSnapshotterTest extends TestCase
{
    private ArticleSnapshotter $snapshotter;

    protected function setUp(): void
    {
        $this->snapshotter = new ArticleSnapshotter();
    }

    public function testItKeepsTheTextsTheTaxonomyAndTheAuthorsButNotThePublication(): void
    {
        $article = $this->article();
        $article->setState(Article::STATE_PUBLISHED);
        $article->setPublishedAt(new \DateTime());
        $article->setFeatured(true);
        $article->setMainCategory($this->category('BREWING'));
        $article->addCategory($this->category('TEA'));
        $article->addCategory($this->category('BREWING'));
        $article->addTag($this->tag('HOT'));
        $article->setAuthors([$this->author('ZOE'), $this->author('ANA')]);
        $this->translate($article, 'es_ES', 'Guía');

        self::assertSame([
            'featured' => true,
            'commentsEnabled' => true,
            'mainCategory' => 'BREWING',
            'categories' => ['BREWING', 'TEA'],
            'tags' => ['HOT'],
            'authors' => ['ZOE', 'ANA'],
            'translations' => [
                'en_US' => ['title' => 'Guide', 'slug' => 'guide', 'excerpt' => null, 'content' => '{"type":"doc"}', 'metaTitle' => null, 'metaDescription' => null, 'imageAlt' => null],
                'es_ES' => ['title' => 'Guía', 'slug' => null, 'excerpt' => null, 'content' => null, 'metaTitle' => null, 'metaDescription' => null, 'imageAlt' => null],
            ],
        ], $this->snapshotter->snapshot($article));
    }

    public function testTheSameArticleHasTheSameHash(): void
    {
        $first = $this->article();
        $first->addTag($this->tag('B'));
        $first->addTag($this->tag('A'));
        $second = $this->article();
        $second->addTag($this->tag('A'));
        $second->addTag($this->tag('B'));

        self::assertSame(
            $this->snapshotter->hash($this->snapshotter->snapshot($first)),
            $this->snapshotter->hash($this->snapshotter->snapshot($second)),
        );

        $second->setTitle('Another guide');
        self::assertNotSame(
            $this->snapshotter->hash($this->snapshotter->snapshot($first)),
            $this->snapshotter->hash($this->snapshotter->snapshot($second)),
        );
    }

    public function testTheChangesNameTheFieldsOfTheArticleAndOfEachLanguage(): void
    {
        $article = $this->article();
        $previous = $this->snapshotter->snapshot($article);

        $article->setFeatured(true);
        $article->addTag($this->tag('HOT'));
        $article->setTitle('Another guide');
        $this->translate($article, 'es_ES', 'Guía');

        self::assertSame(
            ['featured', 'tags', 'en_US.title', 'es_ES.title'],
            $this->snapshotter->changes($previous, $this->snapshotter->snapshot($article)),
        );
    }

    public function testTheFirstVersionHasNoChanges(): void
    {
        self::assertSame([], $this->snapshotter->changes(null, $this->snapshotter->snapshot($this->article())));
    }

    private function article(): Article
    {
        $article = new Article();
        $article->setCurrentLocale('en_US');
        $article->setFallbackLocale('en_US');
        $article->setTitle('Guide');
        $article->setSlug('guide');
        $article->setContent('{"type":"doc"}');

        return $article;
    }

    private function translate(Article $article, string $locale, string $title): void
    {
        $translation = new ArticleTranslation();
        $translation->setLocale($locale);
        $translation->setTitle($title);
        $article->addTranslation($translation);
    }

    private function category(string $code): ArticleCategory
    {
        $category = new ArticleCategory();
        $category->setCode($code);

        return $category;
    }

    private function tag(string $code): ArticleTag
    {
        $tag = new ArticleTag();
        $tag->setCode($code);

        return $tag;
    }

    private function author(string $code): Author
    {
        $author = new Author();
        $author->setCode($code);

        return $author;
    }
}
