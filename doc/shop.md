[Docs index](README.md)

# Shop

The blog has its own pages in the shop, under the prefix its routes are imported with (`/{_locale}/blog`, see
[installation](installation.md#4-import-the-routes)). The main menu of the store links to them.

| Page | Path | |
| --- | --- | --- |
| Index | `/blog` | The latest articles. `?q=` searches them. |
| Article | `/blog/{slug}` | |
| Preview | `/blog/preview/{code}` | An article readers don't see yet, only with a [signed link](articles.md#preview). |
| Category | `/blog/category/{slug}` | With the articles of its subcategories. |
| Tag | `/blog/tag/{slug}` | |
| Author | `/blog/author/{slug}` | Who they are, their links and their articles. Disabled authors have no page. |
| Month | `/blog/{year}/{month}` | |

Readers see the articles that are published, whose publication date has come, in the channel they browse and
written in their language (see [publishing](articles.md#publishing)). Listings go from the newest, and their
pages hold as many articles as the blog of the channel lists ([configuration](configuration.md)). Where the
blog is disabled, every page is a 404, and so is a category or tag not written in the language.

The pages that list articles have a sidebar with the description of the blog, the search, the categories
written in the language, the tags some article shows and the months with articles. The first page of the
index shows the newest featured articles above the others, and no page lists them again
([configuration](configuration.md#featured-articles)).

## Reading an article

The article page is one column, for reading:

- A table of contents, from the headings of the content, when it has at least 3. Each entry leads to its
  heading.
- Links to share it on WhatsApp, X, LinkedIn, Facebook, Pinterest (when the article has an image) and by
  email, and a button that copies its address. They are plain links to each network: no script of theirs is
  loaded. The button needs the [shop assets](installation.md#5-install-the-assets); without them, it doesn't
  show. A preview has none of them.
- The 3 latest articles below it, without the one being read.

Each is a hookable of the article page, with its settings in the hook:

```yaml
sylius_twig_hooks:
    hooks:
        'odiseo_blog.shop.article.show.content':
            toc:
                configuration:
                    min_entries: 4
            share:
                configuration:
                    networks: ['whatsapp', 'linkedin', 'email']   # which ones, and in what order
        'odiseo_blog.shop.article.show':
            latest:
                props:
                    limit: 6   # 12 at most; 0 hides them
```

In templates, `odiseo_blog_toc(article)` gives the headings of an article with their anchors.

## Addresses

When the slug of an article changes, its old address redirects to the new one (301), in each language. That
holds for any change of slug, from the form, from [restoring a version](articles.md#history) or from code, once
the publication date of the article has come: the address of a draft was never public. An address leads to
the article readers see there, if any; only then to one that had it before. Old addresses of an article
readers no longer see are a 404. Categories, tags and authors don't keep their old addresses.

Switching the language of the store keeps the reader in the page: the article, category or tag at its slug in
the new language, or the index of the blog when it isn't written in it. Authors, months and the index are in
every language. It comes from a decorator of Sylius' `sylius_shop.locale_switcher` that looks at the page the
reader comes from (`Referer`); without it, or outside the blog, the store decides, as always.

In code, `odiseo_blog.shop.alternate_url_resolver` gives the address of a page of the blog in another language.

## Articles in other pages

Twig components show articles in any page of the store, as Sylius' own product lists do. None is added to the
store's pages: hook them where you want them.

| Component | Lists | Props |
| --- | --- | --- |
| `odiseo_blog_shop:article:latest` | The newest articles. | `limit`, `exclude` (an article) |
| `odiseo_blog_shop:article:featured` | The newest featured articles. | `limit` |
| `odiseo_blog_shop:article:by_category` | The newest of a category, with its subcategories. | `limit`, `category` (its code or the category) |
| `odiseo_blog_shop:article:by_tag` | The newest with a tag. | `limit`, `tag` (its code or the tag) |
| `odiseo_blog_shop:article:card` | One article. | `article` or `code`, `headingLevel` (2) |

`limit` is 3 by default and 12 at most. They list what readers see in the channel and language of the page, and
nothing where the blog is disabled or the category or tag doesn't exist, so a page never breaks because of
them. For the home page:

```yaml
sylius_twig_hooks:
    hooks:
        'sylius_shop.homepage.index':
            odiseo_blog_latest:
                component: 'odiseo_blog_shop:article:latest'
                props:
                    limit: 3
                configuration:
                    title: 'app.homepage.from_the_blog'   # a translation key; the name of the list by default
                    columns: 3
                priority: -100
            odiseo_blog_coffee:
                component: 'odiseo_blog_shop:article:by_category'
                props:
                    category: 'COFFEE'
                priority: -200
```

The lists are drawn by `@OdiseoSyliusBlogPlugin/shop/article/list.html.twig`, with a title and a link to see all
of them (`link: false` in the configuration hides it). The `template` prop draws them with your own. In a
template:

```twig
{{ component('odiseo_blog_shop:article:by_tag', {tag: 'HOT_DRINKS', limit: 4}) }}
```

Every card of the blog, in its pages and in these lists, is the `odiseo_blog_shop:article:card` component, drawn
with the `odiseo_blog.shop.article.card` hook: `image`, `body` and `footer`. Changing a hookable there changes
every card.

## Changing the pages

The pages are drawn with Twig hooks and Bootstrap, like the pages of Sylius:

- `odiseo_blog.shop.listing` and below are shared by the pages that list articles. To change one page, use
  `odiseo_blog.shop.<page>.listing…`, where the page is `index`, `search`, `category`, `tag`, `author` or
  `archive`. The author page already replaces the header of the list that way.
- `odiseo_blog.shop.article.show` and below draw an article.
- The preview draws the same hooks with `preview` in their context, so anything that shouldn't be in a preview can
  check `hookable_metadata.context.preview`.
- The link in the menu is the `odiseo_blog` hookable of `sylius_shop.base.header.navbar.menu`. Sylius draws
  that menu only when the channel has categories to show. To leave the menu alone:

```yaml
sylius_twig_hooks:
    hooks:
        'sylius_shop.base.header.navbar.menu':
            odiseo_blog:
                enabled: false
```

Each route draws its own template; nothing in the request chooses one.

## Search

`?q=` on the index looks for the phrase in the title, the excerpt and the text of the articles, in the language
of the reader. It needs at least 3 characters, and `%` and `_` are taken literally.

`Odiseo\SyliusBlogPlugin\Shop\LikeArticleSearch` does it with a `LIKE` that works on MySQL, MariaDB and
PostgreSQL. Measured with 1,000 articles of 800 words each, counting the results and loading the first page:

| Database | A rare word | A word in every article | No match |
| --- | --- | --- | --- |
| MySQL 8.4 | 42 ms | 10 ms | 54 ms |
| PostgreSQL 16 | 75 ms | 35 ms | 68 ms |

That is enough for a blog of a few thousand articles. For more, or for relevance and stemming, implement
`Odiseo\SyliusBlogPlugin\Shop\ArticleSearchInterface` with your search engine and replace the
`odiseo_blog.shop.search` service with it.
