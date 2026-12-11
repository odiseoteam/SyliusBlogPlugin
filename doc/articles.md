[Docs index](README.md)

# Articles

Articles are managed in the admin, under **Blog › Articles**. The list shows each article's image, title, code, state,
publication date, authors and channels. It can be searched by code and title, and filtered by state (draft, scheduled,
published or archived), channel, category, author and publication date.

| Field | | Notes |
| --- | --- | --- |
| Code | Required | Unique. Letters, numbers, dashes and underscores. It can't be changed later. |
| Publication date | Optional | Empty, it takes the moment the article is published. In the future, the article is scheduled. It orders the listings. |
| Featured | | |
| Comments enabled | | On by default. |
| Authors | Optional | Enabled [authors](authors.md), in byline order: the order they are added in. To move one, remove it and add it again. A new article starts signed by the author linked to the administrator writing it. |
| Channels | Optional | All of them are checked on a new article. A published article needs at least one. |
| Image | Optional | Stored like the rest of the [images](images.md). A button removes it, with its file and thumbnails. |
| Main category | Optional | It is added to the categories when saving. |
| Categories and tags | Optional | |
| Title | Required, per locale | |
| Slug | Required, per locale | Unique per locale. The button next to it generates it from the title. Once the article has been published, its old address [redirects](shop.md#addresses) to the new one. |
| Excerpt | Per locale | A summary for listings and search results. |
| Content | Per locale | Written with the [editor](editor.md). It is checked when saving: see [content](content.md). |
| Image alt text | Per locale | Describes the image for those who can't see it. |
| Meta title and description | Per locale | |

New articles are drafts.

## Publishing

An article is a draft, published or archived. Readers see an article that is published, whose publication date
has come, in the channel they browse and written in their language. A published article with its date still to
come shows as **Scheduled**, with the date, and readers see it from then on, with no cron job.

| Action | From | To | |
| --- | --- | --- | --- |
| **Save and publish** | Draft | Published | Saves the changes too. Without a publication date, it takes the current one. |
| **Unpublish** | Published | Draft | Keeps the publication date. |
| **Archive** | Draft or published | Archived | Keeps when it was archived. |
| **Restore** | Archived | Draft | |

**Save and publish** and **Restore** are next to **Update** on the article; **Unpublish**, **Archive** and
**Duplicate** are under **Actions**, and ask first. The list publishes or restores an article from its row, and
publishes or archives the checked ones at once: those it can't change are listed with the reason.

A published article needs at least one channel: without one, publishing it, or saving it without channels, is
refused and says why. **Save and publish** still saves the other changes.

**Duplicate** saves a draft copy, without a publication date, and opens it. Its code and slugs end in `-copy`
(`-copy-2` and on when taken), and the image is copied to a file of its own. The copy starts its own history.

The states are the `odiseo_blog_article` Symfony workflow, so listen to its events
(`workflow.odiseo_blog_article.completed.publish` and the like) to act when an article changes. In code,
`ArticleVisibilityCheckerInterface` tells whether readers see an article, and
`ArticleRepositoryInterface::createVisibleQueryBuilder()` lists the ones they see, with the same rule.

When the image lacks its alt text in a language the article is written in, the form warns about it. The article
can still be saved.

## Preview

**Preview** on the article opens it in the shop, as it was last saved, before readers see it. With several
channels or languages, it asks which. A notice on top says it is a preview. It isn't offered on an archived
article, and is disabled while the article has no channel that shows the blog.

**Actions › Share preview** gives a link for people outside the admin, that lasts 1, 7 or 30 days
([configurable](configuration.md#preview)) and shows the article as it is saved each time it is opened.

Anyone with a link can see the article, and a link can't be cancelled on its own: it stops working when it
expires, or at once when the article is archived, deleted or taken out of the channel. Once the article is published, its
links lead to its page. The preview tells search engines not to list it, isn't cached, and doesn't give its
link to the sites it links to.

The links are signed with the secret of the application (`kernel.secret`), so changing it cancels all of them.

## History

Each time an article is saved with a change, from the admin or from code, a version of it is kept. **History**,
next to **Back** and **Save** on the article, lists them from the newest: when each was saved, by which
administrator ("Automatically" when it was saved without one, such as from a command), and what changed, grouped
by language. The latest one is marked as current. Saving without changes keeps no version.

A version keeps the title, slug, excerpt, content, image alt text and meta of every language, whether the article
is featured and takes comments, and its main category, categories, tags and authors. It doesn't keep the state,
the publication date, the channels or the image: restoring a version never publishes, hides or breaks an article.

Opening a version shows its texts per language, with its content drawn, and its details; what changed in it is
marked. **Previous** and **Next** go through the versions without going back to the list.

**Restore** asks first, then saves the article as it was in that version. What the article held until then stays
in the history as the version before, so a restore can be undone by restoring that one. The article ends up with
the languages of the version. When the result isn't valid, such as a slug another article took since, nothing is
saved and the error says why. Categories, tags and authors deleted since are left out, and a message lists them.

Each article keeps its newest 50 versions; saving one more deletes the oldest. The limit is set in
`odiseo_sylius_blog.history.max_versions`, see [configuration](configuration.md#history). Deleting an article
deletes its history.
