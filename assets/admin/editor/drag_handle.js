import { computePosition, offset } from '@floating-ui/dom';
import { Extension } from '@tiptap/core';
import { NodeSelection, Plugin, PluginKey, TextSelection } from '@tiptap/pm/state';

/** The block of the document the selection is in: its index and where it starts. */
function currentBlock(state) {
    const { selection, doc } = state;
    const index = selection.$from.index(0);
    if (index >= doc.childCount) {
        return null;
    }
    let start = 0;
    for (let at = 0; at < index; at += 1) {
        start += doc.child(at).nodeSize;
    }

    return { index, start };
}

/** The block of the document under a point of the screen, as the position before it. */
function blockAt(view, left, top) {
    const found = view.posAtCoords({ left, top });
    if (!found) {
        return null;
    }
    const $pos = view.state.doc.resolve(found.inside >= 0 ? found.inside : found.pos);

    return $pos.depth > 0 ? $pos.before(1) : (view.state.doc.nodeAt($pos.pos) ? $pos.pos : null);
}

/**
 * Moves the blocks of the document: Alt+Shift+↑/↓ swaps the current one with its neighbour, and the handle
 * beside the block under the mouse drags it (a click on the handle selects it).
 */
export const BlockMover = Extension.create({
    name: 'blockMover',

    addOptions() {
        return { handle: null };
    },

    addCommands() {
        return {
            moveBlock: (direction) => ({ state, tr, dispatch }) => {
                const block = currentBlock(state);
                const target = block ? block.index + (direction === 'up' ? -1 : 1) : -1;
                if (target < 0 || target >= state.doc.childCount) {
                    return false;
                }
                if (dispatch) {
                    const { doc, selection } = state;
                    const node = doc.child(block.index);
                    const other = doc.child(target);
                    const from = direction === 'up' ? block.start - other.nodeSize : block.start;
                    const moved = direction === 'up' ? from : from + other.nodeSize;
                    tr.replaceWith(from, from + node.nodeSize + other.nodeSize, direction === 'up' ? [node, other] : [other, node]);
                    const shift = moved - block.start;
                    tr.setSelection(selection instanceof NodeSelection
                        ? NodeSelection.create(tr.doc, moved)
                        : TextSelection.create(tr.doc, selection.from + shift, selection.to + shift));
                    tr.scrollIntoView();
                }

                return true;
            },
        };
    },

    addKeyboardShortcuts() {
        return {
            'Alt-Shift-ArrowUp': () => this.editor.commands.moveBlock('up'),
            'Alt-Shift-ArrowDown': () => this.editor.commands.moveBlock('down'),
        };
    },

    addProseMirrorPlugins() {
        const { handle } = this.options;
        if (!handle) {
            return [];
        }

        return [new Plugin({
            key: new PluginKey('blockMover'),
            view: (view) => {
                let block = null;
                const hide = () => {
                    block = null;
                    handle.remove();
                };
                const show = (pos) => {
                    const dom = view.nodeDOM(pos);
                    if (!(dom instanceof HTMLElement)) {
                        hide();

                        return;
                    }
                    block = pos;
                    view.dom.parentElement.appendChild(handle);
                    computePosition(dom, handle, { placement: 'left-start', middleware: [offset(4)] })
                        .then(({ x, y }) => Object.assign(handle.style, { position: 'absolute', left: `${x}px`, top: `${y}px` }));
                };
                const onMouseMove = (event) => {
                    if (!view.editable || event.target === handle || handle.contains(event.target)) {
                        return;
                    }
                    const rect = view.dom.getBoundingClientRect();
                    // The handle stands left of the text: look for the block a little inside the content.
                    const pos = blockAt(view, rect.left + 24, event.clientY);
                    const node = pos === null ? null : view.state.doc.nodeAt(pos);
                    // An empty paragraph has the "+" there instead, and nothing to move.
                    if (!node || (node.isTextblock && node.content.size === 0)) {
                        hide();
                    } else if (pos !== block) {
                        show(pos);
                    }
                };
                const select = () => {
                    if (block !== null && block < view.state.doc.content.size) {
                        view.dispatch(view.state.tr.setSelection(NodeSelection.create(view.state.doc, block)));
                    }
                };
                const onClick = () => {
                    select();
                    view.focus();
                };
                const onDragStart = (event) => {
                    if (block === null) {
                        return;
                    }
                    select();
                    const slice = view.state.selection.content();
                    // ProseMirror moves what it drags when the drop lands in the editor.
                    view.dragging = { slice, move: true };
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', slice.content.textBetween(0, slice.content.size, '\n\n'));
                    const dom = view.nodeDOM(block);
                    if (dom instanceof HTMLElement) {
                        event.dataTransfer.setDragImage(dom, 0, 0);
                    }
                };
                const container = view.dom.parentElement;
                container.addEventListener('mousemove', onMouseMove);
                container.addEventListener('mouseleave', hide);
                handle.addEventListener('click', onClick);
                handle.addEventListener('dragstart', onDragStart);
                handle.addEventListener('dragend', hide);

                return {
                    update: () => {
                        if (block !== null && block >= view.state.doc.content.size) {
                            hide();
                        }
                    },
                    destroy: () => {
                        container.removeEventListener('mousemove', onMouseMove);
                        container.removeEventListener('mouseleave', hide);
                        handle.removeEventListener('click', onClick);
                        handle.removeEventListener('dragstart', onDragStart);
                        handle.removeEventListener('dragend', hide);
                        handle.remove();
                    },
                };
            },
        })];
    },
});
