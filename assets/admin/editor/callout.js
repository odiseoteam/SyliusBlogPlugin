import { Node } from '@tiptap/core';
import { insertBlock } from './blocks.js';

// Same tones as the callout node of the server.
export const CALLOUT_TONES = ['info', 'success', 'warning', 'danger'];

/** A box of paragraphs and lists that stands out. Its tone is picked in a select inside the box. */
export const Callout = Node.create({
    name: 'callout',
    group: 'block',
    content: '(paragraph | bulletList | orderedList)+',
    defining: true,
    draggable: true,

    addOptions() {
        return { label: 'Tone', tones: {} };
    },

    addAttributes() {
        return {
            tone: {
                default: 'info',
                parseHTML: (element) => (CALLOUT_TONES.includes(element.dataset.tone) ? element.dataset.tone : 'info'),
                renderHTML: (attributes) => ({ 'data-tone': attributes.tone }),
            },
        };
    },

    parseHTML() {
        return [{ tag: 'div[data-type="callout"]' }];
    },

    renderHTML({ HTMLAttributes }) {
        return ['div', { 'data-type': 'callout', ...HTMLAttributes }, 0];
    },

    addNodeView() {
        return ({ node, getPos, editor }) => {
            const dom = document.createElement('div');
            const select = dom.appendChild(document.createElement('select'));
            select.className = 'form-select form-select-sm';
            select.contentEditable = 'false';
            select.setAttribute('aria-label', this.options.label);
            CALLOUT_TONES.forEach((tone) => {
                select.appendChild(new Option(this.options.tones[tone] ?? tone, tone));
            });
            select.addEventListener('change', () => {
                const pos = getPos();
                if (typeof pos === 'number') {
                    editor.view.dispatch(editor.state.tr.setNodeAttribute(pos, 'tone', select.value));
                }
            });
            const contentDOM = dom.appendChild(document.createElement('div'));
            const draw = (current) => {
                dom.className = `odiseo-blog-editor__callout alert alert-${current.attrs.tone}`;
                dom.dataset.tone = current.attrs.tone;
                select.value = current.attrs.tone;
            };
            draw(node);

            return {
                dom,
                contentDOM,
                update: (updated) => {
                    if (updated.type.name !== this.name) {
                        return false;
                    }
                    draw(updated);

                    return true;
                },
                stopEvent: (event) => select.contains(event.target),
                ignoreMutation: (mutation) => select.contains(mutation.target),
            };
        };
    },

    addCommands() {
        return {
            setCallout: (attrs = {}) => ({ state, commands }) => insertBlock(this.type, attrs, state, commands),
        };
    },
});
