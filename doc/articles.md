[Docs index](README.md)

# Articles

Articles are managed in the admin, under **Blog › Articles**. The list shows each article's image, title, code, state,
publication date, authors and channels. It can be searched by code and title, and filtered by state, channel,
category, author and publication date.

| Field | | Notes |
| --- | --- | --- |
| Code | Required | Unique. Letters, numbers, dashes and underscores. It can't be changed later. |
| Featured | | |
| Comments enabled | | On by default. |
| Authors | Optional | Enabled [authors](authors.md), in byline order: the order they are added in. To move one, remove it and add it again. A new article starts signed by the author linked to the administrator writing it. |
| Channels | Optional | All of them are checked on a new article. Without channels, the article isn't shown anywhere. |
| Image | Optional | Stored like the rest of the [images](images.md). A button removes it, with its file and thumbnails. |
| Main category | Optional | It is added to the categories when saving. |
| Categories and tags | Optional | |
| Title | Required, per locale | |
| Slug | Required, per locale | Unique per locale. The button next to it generates it from the title. |
| Excerpt | Per locale | A summary for listings and search results. |
| Content | Per locale | Written with the [editor](editor.md). It is checked when saving: see [content](content.md). |
| Image alt text | Per locale | Describes the image for those who can't see it. |
| Meta title and description | Per locale | |

New articles are drafts.

When the image lacks its alt text in a language the article is written in, the form warns about it. The article
can still be saved.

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
