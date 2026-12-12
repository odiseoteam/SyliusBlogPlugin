[Docs index](README.md)

# Editor

The content of an article is written with a [Tiptap](https://tiptap.dev) editor. It saves the Tiptap JSON
that the server validates and draws (see [content](content.md)). Install its assets as shown in
[installation](installation.md#5-install-the-assets).

## The toolbar

| Tool | Does |
| --- | --- |
| Text style | Paragraph, or a heading of level 2, 3 or 4. The title of the article is the level 1. |
| Bold, italic, underline, strikethrough, code | Format the selected text. |
| Link | Opens a dialog with the address, opening it in a new tab, and `nofollow` or `sponsored`. With no text selected, the address is added as the text of the link. `Ctrl+K` opens it too. |
| Clear formatting | Removes the formats and turns the blocks back into paragraphs. |
| Lists, quote, code block | Turn the blocks of the selection into a list, a quote or code, and back. |
| Align left, center, right | Aligns the paragraphs and headings of the selection, or the selected image. An image floats to the left or right with the text around it; one of the full width cannot be aligned. There is no justify: it leaves gaps between words on phones. |
| Table | Inserts a table with a header row, and adds or deletes rows and columns. |
| Insert | Adds one of the blocks below. |
| Undo, redo | |

Selecting text also shows bold, italic, link and code over it.
Below the editor are the words and the reading time, counted as the server counts them.

## Blocks

The "Insert" menu, the "/" typed at the start of a word and the "+" beside an empty paragraph offer the same
blocks. After "/", what you type filters them (by name or by a few other words, like "title" for the headings);
the arrows move, Enter adds the block in place of the "/" and Escape closes the menu.

| Block | Adds |
| --- | --- |
| Heading 2, 3, 4 | A heading. The title of the article is the level 1. |
| Lists, quote, code block | The block, or turns the paragraph into it. |
| Image | Uploads an image, with its alt text, a caption and its size: small, medium or the full width of the text (see [content](content.md#images)). |
| Gallery | Uploads several images, each with its alt text, with a caption and 2, 3 or 4 columns. |
| Video | A YouTube or Vimeo address. |
| Callout | A box that stands out, of paragraphs and lists. Its tone (info, success, warning or danger) is picked in the box. |
| FAQ | Questions, each with its answer. Enter in a question goes to its answer; Enter in an empty paragraph at the end of an answer adds a question; Enter or Backspace in an empty question takes it out. |
| Table, divider | |
| HTML block | HTML for what has no block of its own. The server sanitizes it when drawing it. |
| Product | Searches the catalog by name or code. The shop shows its card while it is enabled in the channel (see [content](content.md#products)). |
| Product grid | Up to 12 products picked one search after the other, or the first ones of a taxon, in a grid or a carousel. |
| Call to action | A button with its text and style that leads to an address, a product or a taxon. |

A callout and a FAQ are added after the list or quote the cursor is in, not inside it.
Images, galleries, videos, HTML blocks, products, grids and calls to action show as cards; a product card shows its name and image, and
an image or a gallery without alt text is marked. A double click, or the same block with the card selected, edits
them. Images pasted or dropped on the text are uploaded and added where they land.

The handle beside the block under the mouse drags it somewhere else; a click on it selects the block.
`Alt+Shift+↑` and `Alt+Shift+↓` move the block of the cursor up or down.

Pasted text keeps what the blog can draw and drops the rest: images of other sites, colors, a level 1 heading (it becomes a
paragraph), links to anything that is not a web page, an email, a phone, a path of the store or an anchor.
A pasted YouTube or Vimeo player becomes a video.

## Without the editor

Without JavaScript, or until the assets are built, the content is a field for the Tiptap JSON. The editor also
leaves that field when it cannot open the content: when it is not JSON, or when it has nodes the editor does
not know (a node of your own without its Tiptap extension, for instance). Opening it would lose them.

## In your own forms

`Odiseo\SyliusBlogPlugin\Form\Type\ContentEditorType` is the editor as a form field. It saves a string with the
JSON, or an empty one for an empty document; validate it with `Odiseo\SyliusBlogPlugin\Validator\Constraints\ValidContent`.

```php
$builder->add('content', ContentEditorType::class, [
    'placeholder' => 'app.ui.write_the_page', // translation key; null for none
    'product_search_url' => null, // leaves products and grids out of the blocks
    'taxon_search_url' => null, // leaves taxons out of grids and calls to action
    'media_upload_url' => null, // leaves images and galleries out of the blocks
]);
```

By default the product tool searches `odiseo_blog_admin_product_search`, an admin route that returns the code,
name and thumbnail of up to 20 products whose code or name contains `query`, or of the codes in `code[]`.
Taxons are searched the same way in `odiseo_blog_admin_taxon_search`, which gives each one its name under its
parents.
Images are uploaded to `odiseo_blog_admin_media_upload` (`POST`, with the `file` and a CSRF token of the
`odiseo_blog_media` id), which answers with the `path`, `width` and `height` of the stored image.

## Your own node

A node of your own (see [content](content.md#your-own-node)) needs a Tiptap extension to be written in the
editor. Add it when the editor asks for its extensions, with the `odiseo-blog-editor:options` event:

```js
// assets/admin/entrypoint.js
import { Node } from '@tiptap/core';

const PullQuote = Node.create({
    name: 'pullQuote',
    group: 'block',
    content: 'paragraph+',
    addAttributes: () => ({ author: { default: '' } }),
    parseHTML: () => [{ tag: 'figure[data-pull-quote]' }],
    renderHTML: ({ HTMLAttributes }) => ['figure', { 'data-pull-quote': '', ...HTMLAttributes }, 0],
    addCommands() {
        return {
            setPullQuote: () => ({ commands }) => commands.insertContent({ type: this.name, content: [{ type: 'paragraph' }] }),
        };
    },
});

document.addEventListener('odiseo-blog-editor:options', (event) => {
    event.detail.extensions.push(PullQuote);
});
```

To offer it with the other blocks (the "Insert" menu, "/" and "+"), add it to a group of the
`odiseo_blog.admin.content_editor.blocks` hook, `text`, `media`, `layout` or `store`, with the command that adds
it; `keywords` is a translation with more words to find it by:

```yaml
# config/packages/sylius_twig_hooks.yaml
sylius_twig_hooks:
    hooks:
        'odiseo_blog.admin.content_editor.blocks.layout':
            pull_quote:
                template: '@OdiseoSyliusBlogPlugin/admin/form/content_editor/block.html.twig'
                configuration: { label: 'app.ui.pull_quote', icon: 'tabler:quote', command: 'setPullQuote' }
                priority: 50
```

A block can open a dialog of the editor instead (`dialog: 'video'`), and `requires: 'media_upload_url'` or
`requires: 'product_search_url'` leaves it out when the field has no such address. A group of your own is a
hookable of `odiseo_blog.admin.content_editor.blocks` with the `block_group.html.twig` template, its `label` and
the name of its hook in `blocks`.

Once the editor starts, `odiseo-blog-editor:ready` gives its Tiptap instance in `event.detail.editor`, to add
your own buttons. The controller is `odiseo-blog-editor`.
