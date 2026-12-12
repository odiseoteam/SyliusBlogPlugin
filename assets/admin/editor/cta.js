import { Node } from '@tiptap/core';
import { insertOrUpdate } from './blocks.js';

// Same rules as the call to action node of the server.
export const CTA_TARGETS = ['url', 'product', 'taxon'];
export const CTA_STYLES = ['primary', 'secondary', 'link'];
export const MAX_CTA_TEXT = 100;

/** A button to an address, a product or a taxon. */
export const Cta = Node.create({
    name: 'cta',
    group: 'block',
    atom: true,
    draggable: true,

    addOptions() {
        // describeProduct(code) and describeTaxon(code) give promises of the names to show as the destination.
        return { label: 'Call to action', describeProduct: null, describeTaxon: null };
    },

    addAttributes() {
        return {
            text: { default: '', rendered: false },
            target: { default: 'url', rendered: false },
            href: { default: null, rendered: false },
            code: { default: null, rendered: false },
            style: { default: 'primary', rendered: false },
        };
    },

    parseHTML() {
        return [{
            tag: 'div[data-type="cta"]',
            getAttrs: (element) => ({
                text: element.getAttribute('data-text') ?? '',
                target: element.getAttribute('data-target') ?? 'url',
                href: element.getAttribute('data-href'),
                code: element.getAttribute('data-code'),
                style: element.getAttribute('data-style') ?? 'primary',
            }),
        }];
    },

    renderHTML({ node }) {
        const { text, target, href, code, style } = node.attrs;

        return [
            'div',
            { 'data-type': 'cta', 'data-text': text, 'data-target': target, 'data-href': href, 'data-code': code, 'data-style': style, class: 'odiseo-blog-editor__block' },
            ['span', { class: 'badge' }, this.options.label],
            ['span', { class: 'odiseo-blog-editor__block-detail' }, text],
        ];
    },

    addNodeView() {
        return ({ node }) => {
            const { text, target, href, code, style } = node.attrs;
            const dom = document.createElement('div');
            dom.className = 'odiseo-blog-editor__block';
            dom.dataset.type = 'cta';
            const badge = dom.appendChild(document.createElement('span'));
            badge.className = 'badge';
            badge.textContent = this.options.label;
            const button = dom.appendChild(document.createElement('span'));
            button.className = style === 'link' ? 'fw-semibold text-primary' : `btn btn-sm btn-${style} pe-none`;
            button.textContent = text;
            const detail = dom.appendChild(document.createElement('span'));
            detail.className = 'odiseo-blog-editor__block-detail';
            detail.textContent = target === 'url' ? href ?? '' : code ?? '';

            const describe = { product: this.options.describeProduct, taxon: this.options.describeTaxon }[target];
            if (code && describe) {
                describe(code)?.then((item) => {
                    if (item) {
                        detail.textContent = `${item.name} · ${item.code}`;
                    }
                });
            }

            return { dom, update: (updated) => updated.type === node.type && JSON.stringify(updated.attrs) === JSON.stringify(node.attrs) };
        };
    },

    addCommands() {
        return {
            // Edits the selected one, or adds one.
            setCta: (attrs) => ({ state, commands }) => insertOrUpdate(this.name, attrs, state, commands),
        };
    },
});
