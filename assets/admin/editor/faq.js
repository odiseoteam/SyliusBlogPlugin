import { Extension, Node } from '@tiptap/core';
import { TextSelection } from '@tiptap/pm/state';
import { insertBlock } from './blocks.js';

/** The depth of the question or answer the position is in, inside its `faqItem`; null outside a FAQ. */
function itemDepth($pos) {
    for (let depth = $pos.depth; depth > 0; depth -= 1) {
        if ($pos.node(depth).type.name === 'faqItem') {
            return depth;
        }
    }

    return null;
}

function isEmptyItem(item) {
    const [question, answer] = [item.child(0), item.child(1)];

    return question.content.size === 0 && answer.childCount === 1 && answer.firstChild.content.size === 0;
}

/** Adds an empty question at `pos`, with the cursor in it. */
function addItem(tr, schema, pos) {
    tr.insert(pos, schema.nodes.faqItem.createAndFill());

    return tr.setSelection(TextSelection.create(tr.doc, pos + 2));
}

/** Takes out the empty question the cursor is in; `after` puts a paragraph after the FAQ for the cursor. */
function removeItem(state, dispatch, after) {
    const { $from } = state.selection;
    const depth = itemDepth($from);
    const faq = $from.node(depth - 1);
    const faqStart = $from.before(depth - 1);
    const itemStart = $from.before(depth);
    const { tr } = state;
    if (faq.childCount === 1) {
        tr.replaceWith(faqStart, faqStart + faq.nodeSize, state.schema.nodes.paragraph.create());
        tr.setSelection(TextSelection.create(tr.doc, faqStart + 1));
    } else {
        tr.delete(itemStart, $from.after(depth));
        if (after) {
            const end = tr.mapping.map(faqStart + faq.nodeSize);
            tr.insert(end, state.schema.nodes.paragraph.create());
            tr.setSelection(TextSelection.create(tr.doc, end + 1));
        } else {
            tr.setSelection(TextSelection.near(tr.doc.resolve(itemStart), -1));
        }
    }
    dispatch?.(tr.scrollIntoView());

    return true;
}

/** Frequently asked questions: one or more `faqItem`, with a button to add one. */
export const Faq = Node.create({
    name: 'faq',
    group: 'block',
    content: 'faqItem+',
    defining: true,
    draggable: true,

    addOptions() {
        return { label: 'FAQ', add: 'Add a question' };
    },

    parseHTML() {
        return [{ tag: 'div[data-type="faq"]' }];
    },

    renderHTML() {
        return ['div', { 'data-type': 'faq' }, 0];
    },

    addNodeView() {
        return ({ node, getPos, editor }) => {
            const dom = document.createElement('div');
            dom.className = 'odiseo-blog-editor__faq';
            const badge = dom.appendChild(document.createElement('span'));
            badge.className = 'badge';
            badge.contentEditable = 'false';
            badge.textContent = this.options.label;
            const contentDOM = dom.appendChild(document.createElement('div'));
            const add = dom.appendChild(document.createElement('button'));
            add.type = 'button';
            add.className = 'btn btn-sm btn-ghost-secondary';
            add.contentEditable = 'false';
            add.textContent = this.options.add;
            let current = node;
            add.addEventListener('click', () => {
                const pos = getPos();
                if (typeof pos === 'number') {
                    editor.view.dispatch(addItem(editor.state.tr, editor.schema, pos + current.nodeSize - 1).scrollIntoView());
                    editor.view.focus();
                }
            });

            return {
                dom,
                contentDOM,
                update: (updated) => {
                    if (updated.type.name !== this.name) {
                        return false;
                    }
                    current = updated;

                    return true;
                },
                stopEvent: (event) => add.contains(event.target),
                ignoreMutation: (mutation) => !contentDOM.contains(mutation.target),
            };
        };
    },

    addCommands() {
        return {
            // Adds a FAQ with an empty question, and the cursor in it.
            setFaq: () => ({ state, chain }) => chain()
                .command(({ commands }) => insertBlock(this.type, {}, state, commands))
                .command(({ tr }) => {
                    const { $from } = tr.selection;
                    const depth = itemDepth($from);
                    if (depth === null) {
                        return false;
                    }
                    tr.setSelection(TextSelection.create(tr.doc, $from.before(depth) + 2));

                    return true;
                })
                .run(),
        };
    },
});

export const FaqItem = Node.create({
    name: 'faqItem',
    content: 'faqQuestion faqAnswer',
    defining: true,

    parseHTML() {
        return [{ tag: 'div[data-type="faq-item"]' }];
    },

    renderHTML() {
        return ['div', { 'data-type': 'faq-item', class: 'odiseo-blog-editor__faq-item' }, 0];
    },
});

/** The text an empty question or answer shows, as a variable of CSS. */
function placeholderStyle(text) {
    return `--odiseo-blog-editor-placeholder: ${JSON.stringify(text)}`;
}

/** The question: one line of text without formatting. */
export const FaqQuestion = Node.create({
    name: 'faqQuestion',
    content: 'text*',
    marks: '',
    defining: true,

    addOptions() {
        return { placeholder: '' };
    },

    parseHTML() {
        return [{ tag: 'div[data-type="faq-question"]' }];
    },

    renderHTML() {
        return ['div', { 'data-type': 'faq-question', class: 'odiseo-blog-editor__faq-question', style: placeholderStyle(this.options.placeholder) }, 0];
    },
});

export const FaqAnswer = Node.create({
    name: 'faqAnswer',
    content: '(paragraph | bulletList | orderedList)+',
    defining: true,

    addOptions() {
        return { placeholder: '' };
    },

    parseHTML() {
        return [{ tag: 'div[data-type="faq-answer"]' }];
    },

    renderHTML() {
        return ['div', { 'data-type': 'faq-answer', class: 'odiseo-blog-editor__faq-answer', style: placeholderStyle(this.options.placeholder) }, 0];
    },
});

/**
 * Writing a FAQ with the keyboard: Enter in the question goes to its answer, Enter in an empty last paragraph
 * of the answer adds a question, and Enter or Backspace in an empty question takes it out.
 */
export const FaqKeymap = Extension.create({
    name: 'faqKeymap',
    priority: 200,

    addKeyboardShortcuts() {
        const enter = ({ editor }) => {
            const { state, view } = editor;
            const { $from, empty } = state.selection;
            const depth = itemDepth($from);
            if (!empty || depth === null) {
                return false;
            }
            const item = $from.node(depth);
            if ($from.parent.type.name === 'faqQuestion') {
                if (isEmptyItem(item) && $from.index(depth - 1) === $from.node(depth - 1).childCount - 1) {
                    return removeItem(state, view.dispatch, true);
                }
                view.dispatch(state.tr.setSelection(TextSelection.near(state.doc.resolve($from.after() + 1))));

                return true;
            }
            const answer = $from.node(depth + 1);
            const inAnswer = $from.depth === depth + 2 && answer.type.name === 'faqAnswer' && $from.parent.type.name === 'paragraph';
            if (!inAnswer || $from.parent.content.size > 0 || $from.index(depth + 1) !== answer.childCount - 1) {
                return false;
            }
            const { tr } = state;
            if (answer.childCount > 1) {
                tr.delete($from.before(), $from.after());
            }
            view.dispatch(addItem(tr, state.schema, tr.mapping.map($from.after(depth))).scrollIntoView());

            return true;
        };
        const backspace = ({ editor }) => {
            const { state, view } = editor;
            const { $from, empty } = state.selection;
            const depth = itemDepth($from);

            return empty && depth !== null && $from.parent.type.name === 'faqQuestion' && isEmptyItem($from.node(depth))
                && removeItem(state, view.dispatch, false);
        };

        return { Enter: enter, Backspace: backspace };
    },
});
