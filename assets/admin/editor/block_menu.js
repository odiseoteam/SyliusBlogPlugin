import { autoUpdate, computePosition, flip, offset, shift } from '@floating-ui/dom';
import { Extension } from '@tiptap/core';
import { PluginKey } from '@tiptap/pm/state';
import { Suggestion } from '@tiptap/suggestion';

/** Lower case and without accents, to search the way people type. */
export function searchable(text) {
    return (text ?? '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
}

/** Whether every word typed after "/" is in the label or the keywords of the block. */
export function matchesBlock(block, query) {
    const text = searchable(`${block.label} ${block.keywords ?? ''}`);

    return searchable(query).split(/\s+/).filter(Boolean).every((word) => text.includes(word));
}

/** The blocks of the "Insert" menu of the toolbar, grouped as there. */
export function blocksOf(toolbar) {
    return [...toolbar.querySelectorAll('[data-odiseo-blog-editor-block]')].map((button) => ({
        button,
        label: button.textContent.trim(),
        keywords: button.dataset.keywords ?? '',
        group: button.closest('[data-odiseo-blog-editor-block-group]')?.getAttribute('aria-label') ?? '',
    }));
}

/**
 * The list of blocks the "/" and the "+" open: it filters what is typed, moves with the arrows and picks with
 * Enter or a click. Picking clicks the button of the block in the toolbar, which does what the toolbar does.
 */
export class BlockMenu {
    constructor(element, blocks) {
        this.element = element;
        this.blocks = blocks;
        this.visible = [];
        this.active = 0;
        this.onPick = null;
        this.onClose = null;
        this.owner = null;
        this.stopFollowing = null;
        this.options = blocks.map((block, index) => {
            const option = document.createElement('div');
            option.id = `${element.id}_${index}`;
            option.className = 'dropdown-item';
            option.setAttribute('role', 'option');
            option.append(...[...block.button.childNodes].map((child) => child.cloneNode(true)));
            option.addEventListener('mousedown', (event) => event.preventDefault());
            option.addEventListener('mousemove', () => this.highlight(this.visible.indexOf(index)));
            option.addEventListener('click', () => this.pick(index));

            return option;
        });
    }

    get isOpen() {
        return !this.element.hidden;
    }

    /**
     * Shows the blocks that match, under the rectangle `anchor` gives, following it when `context` (the element
     * it is in) scrolls; with none it stays closed. `owner` is the element with the focus, which tells assistive
     * technologies the option it is on. `onClose` learns why it closed: `pick`, `escape` or nothing.
     */
    open(anchor, query, { onPick, owner, context = owner, onClose = null }) {
        this.onPick = onPick;
        this.onClose = onClose;
        this.owner = owner;
        this.visible = this.blocks.flatMap((block, index) => (matchesBlock(block, query) ? [index] : []));
        if (this.visible.length === 0) {
            this.close();

            return;
        }

        const groups = new Map();
        this.visible.forEach((index) => {
            const { group } = this.blocks[index];
            if (!groups.has(group)) {
                groups.set(group, []);
            }
            groups.get(group).push(this.options[index]);
        });
        this.element.replaceChildren(...[...groups].map(([label, options]) => {
            const group = document.createElement('div');
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', label);
            const header = group.appendChild(document.createElement('span'));
            header.className = 'dropdown-header';
            header.setAttribute('aria-hidden', 'true');
            header.textContent = label;
            group.append(...options);

            return group;
        }));
        this.element.hidden = false;
        owner.setAttribute('aria-controls', this.element.id);
        owner.setAttribute('aria-expanded', 'true');
        this.highlight(0);
        const reference = { getBoundingClientRect: anchor, contextElement: context };
        this.stopFollowing?.();
        this.stopFollowing = autoUpdate(reference, this.element, () => computePosition(reference, this.element, {
            strategy: 'fixed',
            placement: 'bottom-start',
            middleware: [offset(4), flip(), shift({ padding: 8 })],
        }).then(({ x, y }) => Object.assign(this.element.style, { left: `${x}px`, top: `${y}px` })));
    }

    close(reason = null) {
        const { onClose } = this;
        this.stopFollowing?.();
        this.stopFollowing = null;
        this.element.hidden = true;
        this.onPick = null;
        this.onClose = null;
        this.owner?.setAttribute('aria-expanded', 'false');
        this.owner?.removeAttribute('aria-activedescendant');
        this.owner = null;
        onClose?.(reason);
    }

    /** Arrows move, Enter picks and Escape closes; true when the menu took the key. */
    handleKey(event) {
        if (!this.isOpen) {
            return false;
        }
        const moves = { ArrowDown: 1, ArrowUp: -1 };
        if (event.key in moves) {
            this.highlight((this.active + moves[event.key] + this.visible.length) % this.visible.length);

            return true;
        }
        if (event.key === 'Enter' || event.key === 'Tab') {
            this.pick(this.visible[this.active]);

            return true;
        }
        if (event.key === 'Escape') {
            this.close('escape');

            return true;
        }

        return false;
    }

    highlight(position) {
        if (position < 0) {
            return;
        }
        this.active = position;
        this.visible.forEach((index, at) => {
            const selected = at === position;
            this.options[index].classList.toggle('active', selected);
            this.options[index].setAttribute('aria-selected', String(selected));
        });
        const option = this.options[this.visible[position]];
        option.scrollIntoView?.({ block: 'nearest' });
        this.owner?.setAttribute('aria-activedescendant', option.id);
    }

    pick(index) {
        const pick = this.onPick;
        this.close('pick');
        pick?.(this.blocks[index]);
    }
}

/** Typing "/" at the start of a word opens the menu of blocks, which filters what follows it. */
export const SlashMenu = Extension.create({
    name: 'slashMenu',

    addOptions() {
        return { menu: null };
    },

    addProseMirrorPlugins() {
        const { menu } = this.options;
        if (!menu) {
            return [];
        }

        return [Suggestion({
            editor: this.editor,
            pluginKey: new PluginKey('slashMenu'),
            char: '/',
            allowSpaces: true,
            allow: ({ state, range }) => !state.doc.resolve(range.from).parent.type.spec.code,
            command: ({ editor, range, props: block }) => {
                editor.chain().focus().deleteRange(range).run();
                block.button.click();
            },
            render: () => {
                const show = ({ clientRect, query, command }) => menu.open(() => clientRect?.() ?? new DOMRect(), query, { onPick: command, owner: this.editor.view.dom });

                return {
                    onStart: show,
                    onUpdate: show,
                    onKeyDown: ({ event }) => menu.handleKey(event),
                    onExit: () => menu.close(),
                };
            },
        })];
    },
});
