/** Updates the selected block of this type, or adds one: after the selected block, or at the cursor. */
export function insertOrUpdate(type, attrs, state, commands) {
    const { selection } = state;
    if (selection.node?.type.name === type) {
        return commands.updateAttributes(type, attrs);
    }

    const content = { type, attrs };

    return selection.node ? commands.insertContentAt(selection.to, content) : commands.insertContent(content);
}

/**
 * Adds an empty block of this node type to the document, with the cursor inside it: where the cursor is, or
 * after the selected block or the block (a list, a quote…) the cursor is in.
 */
export function insertBlock(type, attrs, state, commands) {
    const node = type.createAndFill(attrs);
    if (node === null) {
        return false;
    }
    const { selection } = state;
    if (selection.node) {
        return commands.insertContentAt(selection.to, node.toJSON());
    }

    return selection.$from.depth > 1 ? commands.insertContentAt(selection.$from.after(1), node.toJSON()) : commands.insertContent(node.toJSON());
}
