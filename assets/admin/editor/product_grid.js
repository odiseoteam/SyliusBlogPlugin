import { Node } from '@tiptap/core';
import { insertOrUpdate } from './blocks.js';

// Same limits as the product grid node of the server.
export const GRID_LAYOUTS = ['grid', 'carousel'];
export const MAX_GRID_PRODUCTS = 12;

/** Products of the catalog, chosen by their codes or the first ones of a taxon. The shop draws their cards. */
export const ProductGrid = Node.create({
    name: 'productGrid',
    group: 'block',
    atom: true,
    draggable: true,

    addOptions() {
        // describeProduct(code) and describeTaxon(code) give promises of what to show in the block.
        return { label: 'Product grid', layouts: {}, taxonLabel: 'First %count% of %taxon%', describeProduct: null, describeTaxon: null };
    },

    addAttributes() {
        return {
            codes: { default: [], rendered: false },
            taxon: { default: null, rendered: false },
            limit: { default: 4, rendered: false },
            layout: { default: 'grid', rendered: false },
        };
    },

    parseHTML() {
        return [{ tag: 'div[data-type="productGrid"]', getAttrs: (element) => readAttributes(element) }];
    },

    renderHTML({ node }) {
        return ['div', { 'data-type': 'productGrid', 'data-attrs': JSON.stringify(node.attrs), class: 'odiseo-blog-editor__block' }, ['span', { class: 'badge' }, this.options.label]];
    },

    addNodeView() {
        return ({ node }) => {
            const dom = document.createElement('div');
            dom.className = 'odiseo-blog-editor__block';
            dom.dataset.type = 'productGrid';
            const badge = dom.appendChild(document.createElement('span'));
            badge.className = 'badge';
            badge.textContent = this.options.label;
            const detail = dom.appendChild(document.createElement('span'));
            detail.className = 'odiseo-blog-editor__block-detail';
            const layout = this.options.layouts[node.attrs.layout] ?? node.attrs.layout;

            if (node.attrs.codes.length > 0) {
                detail.textContent = `${node.attrs.codes.join(', ')} · ${layout}`;
                Promise.all(node.attrs.codes.map((code) => this.options.describeProduct?.(code) ?? Promise.resolve(null))).then((products) => {
                    products.filter((product) => product?.image).forEach((product) => {
                        const image = document.createElement('img');
                        image.src = product.image;
                        image.alt = '';
                        image.className = 'avatar avatar-sm';
                        dom.insertBefore(image, detail);
                    });
                    detail.textContent = `${products.map((product, index) => product?.name ?? node.attrs.codes[index]).join(', ')} · ${layout}`;
                });
            } else {
                const describe = (name) => `${this.options.taxonLabel.replace('%count%', node.attrs.limit).replace('%taxon%', name)} · ${layout}`;
                detail.textContent = describe(node.attrs.taxon ?? '');
                this.options.describeTaxon?.(node.attrs.taxon)?.then((taxon) => {
                    if (taxon) {
                        detail.textContent = describe(taxon.name);
                    }
                });
            }

            return { dom, update: (updated) => updated.type === node.type && JSON.stringify(updated.attrs) === JSON.stringify(node.attrs) };
        };
    },

    addCommands() {
        return {
            // Edits the selected one, or adds one.
            setProductGrid: (attrs) => ({ state, commands }) => insertOrUpdate(this.name, attrs, state, commands),
        };
    },
});

function readAttributes(element) {
    try {
        const attrs = JSON.parse(element.getAttribute('data-attrs') ?? '{}');

        return typeof attrs === 'object' && attrs !== null ? attrs : {};
    } catch {
        return {};
    }
}
