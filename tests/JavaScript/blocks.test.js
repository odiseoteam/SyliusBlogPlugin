import { Editor } from '@tiptap/core';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { BlockMenu, blocksOf, matchesBlock, searchable } from '../../assets/admin/editor/block_menu.js';
import { createExtensions, serialize } from '../../assets/admin/editor/extensions.js';

let editor;

function createEditor(content = null, options = {}) {
    editor = new Editor({ element: document.body.appendChild(document.createElement('div')), extensions: createExtensions(options), content });

    return editor;
}

function content() {
    return JSON.parse(serialize(editor)).content;
}

/** Presses a key in the editor as the keyboard would. */
function press(key, modifiers = {}) {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...modifiers });

    return editor.view.someProp('handleKeyDown', (handler) => handler(editor.view, event)) ?? false;
}

// The "Insert" menu of the toolbar, as the form theme draws it.
function toolbar() {
    const element = document.createElement('div');
    element.innerHTML = `
        <div role="group" aria-label="Text" data-odiseo-blog-editor-block-group>
            <button type="button" data-odiseo-blog-editor-block data-keywords="title">Heading 2</button>
            <button type="button" data-odiseo-blog-editor-block>Bulleted list</button>
        </div>
        <div role="group" aria-label="Blocks" data-odiseo-blog-editor-block-group>
            <button type="button" data-odiseo-blog-editor-block data-keywords="note warning">Callout</button>
            <button type="button" data-odiseo-blog-editor-block>Divider</button>
        </div>`;

    return element;
}

function menu() {
    const element = document.body.appendChild(document.createElement('div'));
    element.id = 'blocks';
    element.hidden = true;

    return new BlockMenu(element, blocksOf(toolbar()));
}

function shown(blockMenu) {
    return [...blockMenu.element.querySelectorAll('[role="option"]')].map((option) => option.textContent.trim());
}

afterEach(() => {
    editor?.destroy();
    editor = null;
    document.body.innerHTML = '';
});

describe('finding a block', () => {
    it('ignores case and accents', () => {
        expect(searchable('Título Ñandú')).toBe('titulo nandu');
        expect(matchesBlock({ label: 'Título 2' }, 'titu')).toBe(true);
    });

    it('needs every word, in the label or the keywords', () => {
        expect(matchesBlock({ label: 'Heading 2', keywords: 'title' }, 'title 2')).toBe(true);
        expect(matchesBlock({ label: 'Heading 2', keywords: 'title' }, 'heading 3')).toBe(false);
        expect(matchesBlock({ label: 'Divider' }, '')).toBe(true);
    });
});

describe('the menu of blocks', () => {
    it('shows the blocks that match, by group, with the first one picked', () => {
        const blockMenu = menu();
        const owner = document.createElement('div');
        blockMenu.open(() => new DOMRect(), 'warn', { onPick: vi.fn(), owner });

        expect(shown(blockMenu)).toEqual(['Callout']);
        expect(blockMenu.element.querySelector('[role="group"]').getAttribute('aria-label')).toBe('Blocks');
        expect(blockMenu.element.querySelector('[aria-selected="true"]').textContent.trim()).toBe('Callout');
        expect(owner.getAttribute('aria-expanded')).toBe('true');
        expect(owner.getAttribute('aria-activedescendant')).toBe(blockMenu.element.querySelector('[aria-selected="true"]').id);
    });

    it('stays closed when nothing matches', () => {
        const blockMenu = menu();
        blockMenu.open(() => new DOMRect(), 'zzz', { onPick: vi.fn(), owner: document.createElement('div') });

        expect(blockMenu.isOpen).toBe(false);
        expect(blockMenu.handleKey(new KeyboardEvent('keydown', { key: 'Enter' }))).toBe(false);
    });

    it('moves with the arrows, around the ends, and picks with Enter', () => {
        const blockMenu = menu();
        const pick = vi.fn();
        blockMenu.open(() => new DOMRect(), '', { onPick: pick, owner: document.createElement('div') });
        blockMenu.handleKey(new KeyboardEvent('keydown', { key: 'ArrowUp' }));
        blockMenu.handleKey(new KeyboardEvent('keydown', { key: 'Enter' }));

        expect(pick).toHaveBeenCalledWith(expect.objectContaining({ label: 'Divider' }));
        expect(blockMenu.isOpen).toBe(false);
    });

    it('picks with a click and closes with Escape', () => {
        const blockMenu = menu();
        const pick = vi.fn();
        const owner = document.createElement('div');
        blockMenu.open(() => new DOMRect(), 'list', { onPick: pick, owner });
        blockMenu.element.querySelector('[role="option"]').click();

        expect(pick).toHaveBeenCalledWith(expect.objectContaining({ label: 'Bulleted list' }));

        const onClose = vi.fn();
        blockMenu.open(() => new DOMRect(), '', { onPick: pick, owner, onClose });
        blockMenu.handleKey(new KeyboardEvent('keydown', { key: 'Escape' }));

        expect(blockMenu.isOpen).toBe(false);
        expect(onClose).toHaveBeenCalledWith('escape');
        expect(owner.getAttribute('aria-expanded')).toBe('false');
        expect(owner.hasAttribute('aria-activedescendant')).toBe(false);
    });
});

describe('the "/" menu', () => {
    it('opens with what is typed after "/" and inserts the block in its place', () => {
        const blockMenu = menu();
        const [, , callout] = blockMenu.blocks;
        callout.button.addEventListener('click', () => editor.commands.setCallout());
        createEditor('<p></p>', { blockMenu });
        editor.chain().focus().insertContent('/call').run();

        expect(shown(blockMenu)).toEqual(['Callout']);
        expect(editor.view.dom.getAttribute('aria-expanded')).toBe('true');

        press('Enter');
        editor.commands.insertContent('Careful');

        expect(blockMenu.isOpen).toBe(false);
        expect(content()).toEqual([{ type: 'callout', attrs: { tone: 'info' }, content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Careful' }] }] }]);
    });

    it('does not open in a code block', () => {
        const blockMenu = menu();
        createEditor('<pre><code></code></pre>', { blockMenu });
        editor.chain().focus().insertContent('/call').run();

        expect(blockMenu.isOpen).toBe(false);
    });
});

describe('moving a block', () => {
    it('swaps it with the one above or below, keeping the cursor in it', () => {
        createEditor('<p>One</p><p>Two</p><p>Three</p>');
        editor.commands.setTextSelection(7);

        expect(press('ArrowUp', { altKey: true, shiftKey: true })).toBe(true);
        expect(content().map((node) => node.content[0].text)).toEqual(['Two', 'One', 'Three']);
        expect(editor.state.selection.$from.parent.textContent).toBe('Two');

        editor.commands.moveBlock('down');
        editor.commands.moveBlock('down');

        expect(content().map((node) => node.content[0].text)).toEqual(['One', 'Three', 'Two']);
    });

    it('does nothing at the ends', () => {
        createEditor('<p>One</p><p>Two</p>');
        editor.commands.setTextSelection(1);

        expect(editor.commands.moveBlock('up')).toBe(false);
    });

    it('moves the whole block, like a list or a selected image', () => {
        createEditor('<ul><li><p>A</p></li><li><p>B</p></li></ul><div data-type="video" data-src="https://vimeo.com/1"></div>');
        editor.chain().setNodeSelection(editor.state.doc.child(0).nodeSize).moveBlock('up').run();

        expect(content().map((node) => node.type)).toEqual(['video', 'bulletList']);
        expect(editor.state.selection.node.type.name).toBe('video');
    });
});

describe('a callout', () => {
    it('is added with the cursor inside, and its tone picked in its select', () => {
        createEditor(null, { labels: { calloutTone: 'Tone', tones: { warning: 'Warning' } } });
        editor.chain().focus().setCallout().insertContent('Careful').run();
        const select = editor.view.dom.querySelector('.odiseo-blog-editor__callout select');
        select.value = 'warning';
        select.dispatchEvent(new Event('change'));

        expect(select.getAttribute('aria-label')).toBe('Tone');
        expect([...select.options].find((option) => option.value === 'warning').textContent).toBe('Warning');
        expect(content()).toEqual([{ type: 'callout', attrs: { tone: 'warning' }, content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Careful' }] }] }]);
    });

    it('goes after the block the cursor is in, or the selected one', () => {
        createEditor('<ul><li><p>Grind</p></li></ul><div data-type="video" data-src="https://vimeo.com/1"></div>');
        editor.chain().setTextSelection(3).setCallout().run();
        const { doc } = editor.state;
        editor.chain().setNodeSelection(doc.child(0).nodeSize + doc.child(1).nodeSize).setCallout().run();

        expect(content().map((node) => node.type)).toEqual(['bulletList', 'callout', 'video', 'callout']);
    });

    it('falls back to the info tone for one it does not know', () => {
        createEditor('<div data-type="callout" data-tone="purple"><p>Text</p></div>');

        expect(content()).toEqual([{ type: 'callout', attrs: { tone: 'info' }, content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Text' }] }] }]);
    });
});

describe('frequently asked questions', () => {
    function faq() {
        return content()[0].content.map((item) => [item.content[0].content?.[0].text ?? '', item.content[1].content.map((block) => block.content?.[0].text ?? '')]);
    }

    it('are added with the cursor in the question, and Enter goes to its answer', () => {
        createEditor();
        editor.chain().focus().setFaq().insertContent('Hot?').run();
        press('Enter');
        editor.commands.insertContent('Yes.');

        expect(faq()).toEqual([['Hot?', ['Yes.']]]);
    });

    it('get one more question with Enter in an empty paragraph at the end of an answer', () => {
        createEditor();
        editor.chain().focus().setFaq().insertContent('Hot?').run();
        press('Enter');
        editor.commands.insertContent('Yes.');
        press('Enter');
        press('Enter');
        editor.commands.insertContent('Cold?');

        expect(faq()).toEqual([['Hot?', ['Yes.']], ['Cold?', ['']]]);
        expect(editor.state.selection.$from.parent.type.name).toBe('faqQuestion');
    });

    it('are left with Enter in an empty last question, which goes away', () => {
        createEditor();
        editor.chain().focus().setFaq().insertContent('Hot?').run();
        press('Enter');
        editor.commands.insertContent('Yes.');
        press('Enter');
        press('Enter');
        press('Enter');
        editor.commands.insertContent('After');

        expect(faq()).toEqual([['Hot?', ['Yes.']]]);
        expect(content()[1]).toEqual({ type: 'paragraph', content: [{ type: 'text', text: 'After' }] });
    });

    it('lose an empty question with Backspace', () => {
        createEditor();
        editor.chain().focus().setFaq().insertContent('Hot?').run();
        press('Enter');
        editor.commands.insertContent('Yes.');
        press('Enter');
        press('Enter');
        press('Backspace');
        editor.commands.insertContent(' Always.');

        expect(faq()).toEqual([['Hot?', ['Yes. Always.']]]);
    });

    it('get a question from the button of the FAQ', () => {
        createEditor(null, { labels: { faqAdd: 'Add a question' } });
        editor.chain().focus().setFaq().run();
        const add = editor.view.dom.querySelector('.odiseo-blog-editor__faq > button');
        add.click();
        editor.commands.insertContent('Second?');

        expect(add.textContent).toBe('Add a question');
        expect(faq()).toEqual([['', ['']], ['Second?', ['']]]);
    });
});
