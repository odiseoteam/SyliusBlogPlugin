import StarterKit from '@tiptap/starter-kit';
import { BubbleMenu } from '@tiptap/extension-bubble-menu';
import { FloatingMenu } from '@tiptap/extension-floating-menu';
import { TableKit } from '@tiptap/extension-table';
import { TextAlign } from '@tiptap/extension-text-align';
import { Placeholder } from '@tiptap/extensions';
import { SlashMenu } from './block_menu.js';
import { Callout } from './callout.js';
import { Cta } from './cta.js';
import { BlockMover } from './drag_handle.js';
import { Faq, FaqAnswer, FaqItem, FaqKeymap, FaqQuestion } from './faq.js';
import { Gallery } from './gallery.js';
import { Html } from './html.js';
import { Image } from './image.js';
import { isAllowedHref } from './links.js';
import { Product } from './product.js';
import { ProductGrid } from './product_grid.js';
import { Video } from './video.js';

export const ALIGNMENTS = ['left', 'center', 'right'];

/**
 * The nodes and marks the blog can draw, and the menus of the editor: `blockMenu` for "/", `insertButton` for
 * the "+" of an empty paragraph, `bubbleMenu` over the selected text and `dragHandle` beside each block.
 */
export function createExtensions({
    placeholder = '',
    labels = {},
    describeProduct = null,
    describeTaxon = null,
    mediaUrl = () => null,
    blockMenu = null,
    insertButton = null,
    bubbleMenu = null,
    dragHandle = null,
} = {}) {
    return [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: {
                openOnClick: false,
                defaultProtocol: 'https',
                HTMLAttributes: { rel: null, target: null },
                isAllowedUri: (url) => isAllowedHref(url),
            },
        }),
        TableKit.configure({ table: { resizable: false } }),
        // Marks the empty blocks inside others too, for the placeholders of the questions and answers.
        Placeholder.configure({ placeholder, includeChildren: true }),
        TextAlign.configure({ types: ['heading', 'paragraph'], alignments: ALIGNMENTS }),
        Video.configure({ label: labels.video ?? 'Video' }),
        Html.configure({ label: labels.html ?? 'HTML' }),
        Product.configure({ label: labels.product ?? 'Product', describe: describeProduct }),
        ProductGrid.configure({
            label: labels.productGrid ?? 'Product grid',
            layouts: labels.layouts ?? {},
            taxonLabel: labels.taxonProducts ?? 'First %count% of %taxon%',
            describeProduct,
            describeTaxon,
        }),
        Cta.configure({ label: labels.cta ?? 'Call to action', describeProduct, describeTaxon }),
        Image.configure({ label: labels.image ?? 'Image', missingAlt: labels.missingAlt ?? 'No alt text', url: mediaUrl }),
        Gallery.configure({ label: labels.gallery ?? 'Gallery', missingAlt: labels.missingAlt ?? 'No alt text', url: mediaUrl }),
        Callout.configure({ label: labels.calloutTone ?? 'Tone', tones: labels.tones ?? {} }),
        Faq.configure({ label: labels.faq ?? 'FAQ', add: labels.faqAdd ?? 'Add a question' }),
        FaqItem,
        FaqQuestion.configure({ placeholder: labels.faqQuestion ?? '' }),
        FaqAnswer.configure({ placeholder: labels.faqAnswer ?? '' }),
        FaqKeymap,
        BlockMover.configure({ handle: dragHandle }),
        SlashMenu.configure({ menu: blockMenu }),
        ...(insertButton ? [FloatingMenu.configure({ element: insertButton, options: { placement: 'left', offset: 4 } })] : []),
        ...(bubbleMenu ? [BubbleMenu.configure({ element: bubbleMenu, shouldShow: showsBubbleMenu })] : []),
    ];
}

/** Over a selection of text that marks can format, while the editor has the focus. */
function showsBubbleMenu({ editor, state }) {
    const { selection } = state;

    return editor.isEditable && editor.view.hasFocus() && !selection.empty && selection.$from.parent.inlineContent
        && !selection.$from.parent.type.spec.code && selection.$from.parent.type.allowsMarkType(state.schema.marks.bold);
}

/** The JSON to save: nothing for an empty document, and without the empty paragraphs at its end. */
export function serialize(editor) {
    if (editor.isEmpty) {
        return '';
    }

    const json = withoutDefaultAlignment(editor.getJSON());
    const content = [...(json.content ?? [])];
    while (content.length > 0 && content.at(-1).type === 'paragraph' && !content.at(-1).content) {
        content.pop();
    }

    return content.length > 0 ? JSON.stringify({ ...json, content }) : '';
}

/** Leaves out the alignment of the blocks that keep the one of the theme. */
function withoutDefaultAlignment(node) {
    const { attrs, content, ...rest } = node;
    const result = { ...rest };
    if (attrs) {
        const { textAlign, ...others } = attrs;
        const kept = textAlign === null ? others : attrs;
        if (Object.keys(kept).length > 0) {
            result.attrs = kept;
        }
    }
    if (content) {
        result.content = content.map(withoutDefaultAlignment);
    }

    return result;
}

/** The text of the document, with a blank line between blocks like the plain text of the server. */
export function textOf(editor) {
    return editor.getText({ blockSeparator: '\n\n' });
}
