import { Controller } from '@hotwired/stimulus';
import { Editor } from '@tiptap/core';
import TomSelect from 'tom-select';
import { BlockMenu, blocksOf } from '../editor/block_menu.js';
import { ALIGNMENTS, createExtensions, serialize, textOf } from '../editor/extensions.js';
import { GALLERY_COLUMNS } from '../editor/gallery.js';
import { IMAGE_PATH, IMAGE_SIZES } from '../editor/image.js';
import { isAllowedHref, relOf, relTokens } from '../editor/links.js';
import { imageFiles, MediaLibrary } from '../editor/media.js';
import { CTA_STYLES, CTA_TARGETS, MAX_CTA_TEXT } from '../editor/cta.js';
import { PRODUCT_CODE } from '../editor/product.js';
import { GRID_LAYOUTS, MAX_GRID_PRODUCTS } from '../editor/product_grid.js';
import { ProductCatalog } from '../editor/products.js';
import { embedUrl } from '../editor/video.js';
import { countWords, readingMinutes } from '../editor/words.js';

// Toolbar commands: what they run and when they show as active.
const COMMANDS = {
    paragraph: { run: (chain) => chain.setParagraph(), active: ['paragraph'] },
    heading: { run: (chain, { level }) => chain.toggleHeading({ level }), active: ['heading', (params) => ({ level: params.level })] },
    bold: { run: (chain) => chain.toggleBold(), active: ['bold'] },
    italic: { run: (chain) => chain.toggleItalic(), active: ['italic'] },
    underline: { run: (chain) => chain.toggleUnderline(), active: ['underline'] },
    strike: { run: (chain) => chain.toggleStrike(), active: ['strike'] },
    code: { run: (chain) => chain.toggleCode(), active: ['code'] },
    bulletList: { run: (chain) => chain.toggleBulletList(), active: ['bulletList'] },
    orderedList: { run: (chain) => chain.toggleOrderedList(), active: ['orderedList'] },
    blockquote: { run: (chain) => chain.toggleBlockquote(), active: ['blockquote'] },
    codeBlock: { run: (chain) => chain.toggleCodeBlock(), active: ['codeBlock'] },
    horizontalRule: { run: (chain) => chain.setHorizontalRule() },
    insertTable: { run: (chain) => chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }) },
    addRowAfter: { run: (chain) => chain.addRowAfter() },
    addColumnAfter: { run: (chain) => chain.addColumnAfter() },
    deleteRow: { run: (chain) => chain.deleteRow() },
    deleteColumn: { run: (chain) => chain.deleteColumn() },
    deleteTable: { run: (chain) => chain.deleteTable() },
    clearFormatting: { run: (chain) => chain.unsetAllMarks().clearNodes() },
    undo: { run: (chain) => chain.undo() },
    redo: { run: (chain) => chain.redo() },
};

const DIALOGS = ['link', 'video', 'html', 'product', 'productGrid', 'cta', 'image', 'gallery'];

export default class extends Controller {
    static targets = [
        'input', 'toolbar', 'surface', 'stats', 'help', 'fallback',
        'modal', 'modalTitle', 'pane', 'modalError', 'removeLink',
        'href', 'newTab', 'nofollow', 'sponsored', 'videoSrc', 'html', 'product',
        'gridSource', 'gridProducts', 'gridTaxon', 'gridLimit', 'gridLayout', 'gridField',
        'ctaText', 'ctaTarget', 'ctaHref', 'ctaProduct', 'ctaTaxon', 'ctaStyle', 'ctaField',
        'imageFile', 'imagePreview', 'imageAlt', 'imageCaption', 'imageSize',
        'galleryFiles', 'galleryList', 'galleryColumns', 'galleryCaption', 'notice',
        'blockMenu', 'insertButton', 'bubbleMenu', 'dragHandle',
    ];

    static values = {
        wordsPerMinute: { type: Number, default: 200 },
        placeholder: String,
        stats: String,
        labels: Object,
        productSearchUrl: String,
        taxonSearchUrl: String,
        mediaUploadUrl: String,
        mediaToken: String,
        mediaUrls: Object,
    };

    connect() {
        const content = this.readContent();
        if (content === undefined) {
            this.showFallback();

            return;
        }

        this.catalog = this.productSearchUrlValue ? new ProductCatalog(this.productSearchUrlValue) : null;
        // Taxons are searched and described the same way.
        this.taxons = this.taxonSearchUrlValue ? new ProductCatalog(this.taxonSearchUrlValue) : null;
        this.media = this.mediaUploadUrlValue
            ? new MediaLibrary({ uploadUrl: this.mediaUploadUrlValue, token: this.mediaTokenValue, urls: this.mediaUrlsValue })
            : null;
        this.uploads = 0;
        // The "/" and the "+" offer the blocks of the "Insert" menu of the toolbar.
        this.blockMenu = this.hasBlockMenuTarget ? new BlockMenu(this.blockMenuTarget, blocksOf(this.toolbarTarget)) : null;
        const extensions = createExtensions({
            placeholder: this.placeholderValue,
            labels: this.labelsValue,
            describeProduct: this.catalog ? (code) => this.catalog.describe(code) : null,
            describeTaxon: this.taxons ? (code) => this.taxons.describe(code) : null,
            mediaUrl: (path, kind) => this.media?.url(path, kind) ?? null,
            blockMenu: this.blockMenu,
            insertButton: this.hasInsertButtonTarget ? this.insertButtonTarget : null,
            bubbleMenu: this.hasBubbleMenuTarget ? this.bubbleMenuTarget : null,
            dragHandle: this.hasDragHandleTarget ? this.dragHandleTarget : null,
        });
        // Applications add their own nodes by listening to this event.
        const { detail } = this.dispatch('options', { detail: { extensions } });

        let invalid = false;
        this.editor = new Editor({
            element: this.surfaceTarget,
            extensions: detail.extensions,
            content,
            enableContentCheck: true,
            onContentError: () => { invalid = true; },
            editorProps: {
                attributes: { class: 'odiseo-blog-editor__content', 'aria-label': this.labelsValue.content ?? '' },
                handleDoubleClickOn: (view, pos, node) => this.editNode(pos, node),
                handleKeyDown: (view, event) => this.handleKeyDown(event),
                handlePaste: (view, event) => this.dropImages(imageFiles(event.clipboardData?.files), null, event),
                handleDrop: (view, event, slice, moved) => !moved
                    && this.dropImages(imageFiles(event.dataTransfer?.files), view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos ?? null, event),
            },
        });

        if (invalid) {
            this.editor.destroy();
            this.editor = null;
            this.showFallback();

            return;
        }

        this.editor.on('update', () => this.sync());
        this.editor.on('transaction', () => this.refreshToolbar());
        this.editor.on('blur', () => {
            if (this.blockMenu?.owner === this.editor.view.dom) {
                this.blockMenu.close();
            }
        });
        this.inputTarget.hidden = true;
        this.helpTargets.forEach((help) => { help.hidden = true; });
        [this.toolbarTarget, this.surfaceTarget, this.statsTarget].forEach((element) => { element.hidden = false; });
        this.refreshToolbar();
        this.refreshStats();
        this.dispatch('ready', { detail: { editor: this.editor } });
    }

    disconnect() {
        this.blockMenu?.close();
        [this.productSelect, this.gridProductsSelect, this.gridTaxonSelect, this.ctaProductSelect, this.ctaTaxonSelect].forEach((select) => select?.destroy());
        this.productSelect = this.gridProductsSelect = this.gridTaxonSelect = this.ctaProductSelect = this.ctaTaxonSelect = null;
        this.editor?.destroy();
        this.editor = null;
    }

    /** Runs a command of the toolbar, or one an extension adds (like `setCallout`). */
    run({ params }) {
        if (!this.editor) {
            return;
        }
        const command = COMMANDS[params.command];
        const chain = this.editor.chain().focus();
        if (command) {
            command.run(chain, params).run();
        } else if (params.command in this.editor.commands) {
            chain[params.command]().run();
        }
    }

    /**
     * The "+" beside an empty paragraph: the menu of blocks under it. The text keeps the focus and passes it
     * the keys, as with "/" (Bootstrap would take the arrows inside a `.dropdown-menu`).
     */
    openBlockMenu() {
        if (!this.editor || !this.blockMenu) {
            return;
        }
        const { view } = this.editor;
        const { from } = view.state.selection;
        const anchor = () => {
            const { left, top, bottom } = view.coordsAtPos(from);

            return new DOMRect(left, top, 0, bottom - top);
        };
        this.blockMenu.open(anchor, '', {
            owner: view.dom,
            onPick: (block) => block.button.click(),
            onClose: () => { this.plusMenu = false; },
        });
        this.plusMenu = this.blockMenu.isOpen;
        this.editor.commands.focus();
    }

    /** Aligns the selected image, or else the blocks of text of the selection. */
    align({ params }) {
        if (!this.editor || !ALIGNMENTS.includes(params.align)) {
            return;
        }
        const node = this.selectedNode();
        if (node?.type.name === 'image') {
            if (node.attrs.size !== 'full') {
                this.editor.chain().focus().updateAttributes('image', { align: params.align }).run();
            }

            return;
        }
        this.editor.chain().focus().setTextAlign(params.align).run();
    }

    open({ params }) {
        if (this.editor && DIALOGS.includes(params.dialog)) {
            this.openDialog(params.dialog);
        }
    }

    apply(event) {
        event?.preventDefault();
        const applied = {
            link: () => this.applyLink(),
            video: () => this.applyVideo(),
            html: () => this.applyHtml(),
            product: () => this.applyProduct(),
            productGrid: () => this.applyProductGrid(),
            cta: () => this.applyCta(),
            image: () => this.applyImage(),
            gallery: () => this.applyGallery(),
        }[this.dialog]?.();
        if (applied) {
            this.modal().hide();
        }
    }

    removeLink() {
        this.editor.chain().focus().extendMarkRange('link').unsetLink().run();
        this.modal().hide();
    }

    // Enter in a field of the dialog applies it instead of sending the form.
    submitOnEnter(event) {
        // Tom Select takes the Enter that picks an option; a select keeps it to choose one.
        if (event.key === 'Enter' && !event.defaultPrevented && !['TEXTAREA', 'SELECT'].includes(event.target.tagName)) {
            this.apply(event);
        }
    }

    readContent() {
        const value = this.inputTarget.value.trim();
        if (value === '') {
            return null;
        }

        try {
            return JSON.parse(value);
        } catch {
            return undefined;
        }
    }

    showFallback() {
        this.fallbackTargets.forEach((fallback) => { fallback.hidden = false; });
    }

    sync() {
        this.inputTarget.value = serialize(this.editor);
        this.refreshStats();
    }

    refreshStats() {
        const words = countWords(textOf(this.editor));
        this.statsTarget.textContent = this.statsValue
            .replace('%words%', String(words))
            .replace('%minutes%', String(readingMinutes(words, this.wordsPerMinuteValue)));
    }

    refreshToolbar() {
        const buttons = (selector) => [this.toolbarTarget, ...this.bubbleMenuTargets].flatMap((bar) => [...bar.querySelectorAll(selector)]);
        buttons('[data-odiseo-blog-editor-command-param]').forEach((button) => {
            const params = { command: button.dataset.odiseoBlogEditorCommandParam, level: Number(button.dataset.odiseoBlogEditorLevelParam) };
            const active = this.isActive(params);
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
            if (params.command === 'undo' || params.command === 'redo') {
                button.disabled = !this.editor.can()[params.command]();
            }
        });
        this.toolbarTarget.querySelectorAll('[data-odiseo-blog-editor-align-param]').forEach((button) => {
            const { active, disabled } = this.alignState(button.dataset.odiseoBlogEditorAlignParam);
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
            button.disabled = disabled;
        });
        buttons('[data-odiseo-blog-editor-dialog-param]').forEach((button) => {
            const active = button.dataset.odiseoBlogEditorDialogParam === 'link' && this.editor.isActive('link');
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }

    /** An image of the full width cannot be aligned, nor the other blocks that are not text. */
    alignState(align) {
        const node = this.selectedNode();
        if (node?.type.name === 'image') {
            return { active: (node.attrs.align ?? 'center') === align, disabled: node.attrs.size === 'full' };
        }
        if (node) {
            return { active: false, disabled: true };
        }
        const { textAlign } = this.editor.getAttributes(this.editor.isActive('heading') ? 'heading' : 'paragraph');

        return { active: (textAlign ?? 'left') === align, disabled: !this.editor.can().setTextAlign(align) };
    }

    isActive(params) {
        const [name, attributes] = COMMANDS[params.command]?.active ?? [];

        return name !== undefined && this.editor.isActive(name, typeof attributes === 'function' ? attributes(params) : undefined);
    }

    editNode(pos, node) {
        if (!DIALOGS.includes(node.type.name)) {
            return false;
        }
        this.editor.chain().setNodeSelection(pos).run();
        this.openDialog(node.type.name);

        return true;
    }

    handleKeyDown(event) {
        // The menu of the "+" takes its keys and closes with any other; the one of "/" gets them from its plugin.
        if (this.plusMenu) {
            if (this.blockMenu.handleKey(event)) {
                return true;
            }
            this.blockMenu.close();
        }
        if ((event.metaKey || event.ctrlKey) && event.key === 'k') {
            this.openDialog('link');

            return true;
        }

        return false;
    }

    openDialog(dialog) {
        this.dialog = dialog;
        const node = this.selectedNode();
        this.paneTargets.forEach((pane) => {
            pane.hidden = pane.dataset.dialog !== dialog;
            if (!pane.hidden) {
                this.modalTitleTarget.textContent = pane.dataset.title;
            }
        });
        this.modalErrorTarget.textContent = '';

        if (dialog === 'link') {
            const { href = '', target = null, rel = null } = this.editor.getAttributes('link');
            this.hrefTarget.value = href ?? '';
            this.newTabTarget.checked = target === '_blank';
            this.nofollowTarget.checked = relTokens(rel).includes('nofollow');
            this.sponsoredTarget.checked = relTokens(rel).includes('sponsored');
            this.removeLinkTarget.hidden = !this.editor.isActive('link');
        } else {
            this.removeLinkTarget.hidden = true;
        }
        if (dialog === 'video') {
            this.videoSrcTarget.value = node?.type.name === 'video' ? node.attrs.src ?? '' : '';
        }
        if (dialog === 'html') {
            this.htmlTarget.value = node?.type.name === 'html' ? node.attrs.html ?? '' : '';
        }
        if (dialog === 'product') {
            this.selectProduct(node?.type.name === 'product' ? node.attrs.code : null);
        }
        if (dialog === 'productGrid') {
            this.openProductGrid(node?.type.name === 'productGrid' ? node.attrs : null);
        }
        if (dialog === 'cta') {
            this.openCta(node?.type.name === 'cta' ? node.attrs : null);
        }
        if (dialog === 'image') {
            this.openImage(node?.type.name === 'image' ? node.attrs : null);
        }
        if (dialog === 'gallery') {
            this.openGallery(node?.type.name === 'gallery' ? node.attrs : null);
        }

        this.modalTarget.addEventListener('shown.bs.modal', () => this.firstField()?.focus(), { once: true });
        this.modal().show();
    }

    applyLink() {
        const href = this.hrefTarget.value.trim();
        if (href === '') {
            this.editor.chain().focus().extendMarkRange('link').unsetLink().run();

            return true;
        }
        if (!isAllowedHref(href)) {
            return this.fail('invalidLink');
        }

        const attributes = {
            href,
            target: this.newTabTarget.checked ? '_blank' : null,
            rel: relOf({ nofollow: this.nofollowTarget.checked, sponsored: this.sponsoredTarget.checked }),
        };
        const chain = this.editor.chain().focus();
        if (this.editor.state.selection.empty && !this.editor.isActive('link')) {
            chain.insertContent({ type: 'text', text: href, marks: [{ type: 'link', attrs: attributes }] });
        } else {
            chain.extendMarkRange('link').setLink(attributes);
        }
        chain.run();

        return true;
    }

    applyVideo() {
        const src = this.videoSrcTarget.value.trim();
        if (embedUrl(src) === null) {
            return this.fail('invalidVideo');
        }
        this.editor.chain().focus().setVideo(src).run();

        return true;
    }

    applyHtml() {
        const html = this.htmlTarget.value.trim();
        if (html === '') {
            if (this.selectedNode()?.type.name === 'html') {
                this.editor.chain().focus().deleteSelection().run();
            }

            return true;
        }
        this.editor.chain().focus().setHtml(html).run();

        return true;
    }

    applyProduct() {
        const code = this.productSelect?.getValue() ?? '';
        if (!PRODUCT_CODE.test(code)) {
            return this.fail('invalidProduct');
        }
        this.editor.chain().focus().setProduct(code).run();

        return true;
    }

    openProductGrid(attrs) {
        this.gridSourceTarget.value = attrs?.taxon && !attrs.codes?.length ? 'taxon' : 'products';
        this.gridLimitTarget.value = attrs?.limit ?? 4;
        this.gridLayoutTarget.value = GRID_LAYOUTS.includes(attrs?.layout) ? attrs.layout : 'grid';
        this.gridProductsSelect ??= this.catalog ? this.searchSelect(this.gridProductsTarget, this.catalog, MAX_GRID_PRODUCTS) : null;
        this.gridTaxonSelect ??= this.taxons ? this.searchSelect(this.gridTaxonTarget, this.taxons, 1) : null;
        this.choose(this.gridProductsSelect, this.catalog, attrs?.codes ?? []);
        this.choose(this.gridTaxonSelect, this.taxons, attrs?.taxon ? [attrs.taxon] : []);
        this.showGridSource();
    }

    /** Shows the field of the source of the grid: chosen products, or a taxon. */
    showGridSource() {
        this.gridFieldTargets.forEach((field) => { field.hidden = field.dataset.gridSource !== this.gridSourceTarget.value; });
    }

    applyProductGrid() {
        const limit = Number.parseInt(this.gridLimitTarget.value, 10);
        const attrs = { codes: [], taxon: null, limit: Number.isInteger(limit) ? Math.min(Math.max(limit, 1), MAX_GRID_PRODUCTS) : 4, layout: this.gridLayoutTarget.value };
        if (this.gridSourceTarget.value === 'taxon') {
            attrs.taxon = this.gridTaxonSelect?.getValue() || null;
            if (!PRODUCT_CODE.test(attrs.taxon ?? '')) {
                return this.fail('invalidTaxon');
            }
        } else {
            attrs.codes = [this.gridProductsSelect?.getValue() ?? []].flat().filter((code) => PRODUCT_CODE.test(code));
            if (attrs.codes.length === 0) {
                return this.fail('invalidProduct');
            }
        }
        this.editor.chain().focus().setProductGrid(attrs).run();

        return true;
    }

    openCta(attrs) {
        this.ctaTextTarget.value = attrs?.text ?? '';
        this.ctaTargetTarget.value = CTA_TARGETS.includes(attrs?.target) ? attrs.target : 'url';
        this.ctaHrefTarget.value = attrs?.target === 'url' ? attrs.href ?? '' : '';
        this.ctaStyleTarget.value = CTA_STYLES.includes(attrs?.style) ? attrs.style : 'primary';
        this.ctaProductSelect ??= this.catalog ? this.searchSelect(this.ctaProductTarget, this.catalog, 1) : null;
        this.ctaTaxonSelect ??= this.taxons ? this.searchSelect(this.ctaTaxonTarget, this.taxons, 1) : null;
        this.choose(this.ctaProductSelect, this.catalog, attrs?.target === 'product' && attrs.code ? [attrs.code] : []);
        this.choose(this.ctaTaxonSelect, this.taxons, attrs?.target === 'taxon' && attrs.code ? [attrs.code] : []);
        this.showCtaTarget();
    }

    /** Shows the field of where the call to action leads: an address, a product or a taxon. */
    showCtaTarget() {
        this.ctaFieldTargets.forEach((field) => { field.hidden = field.dataset.ctaTarget !== this.ctaTargetTarget.value; });
    }

    applyCta() {
        const text = this.ctaTextTarget.value.trim();
        if (text === '' || text.length > MAX_CTA_TEXT) {
            return this.fail('invalidCtaText');
        }
        const target = this.ctaTargetTarget.value;
        const attrs = { text, target, href: null, code: null, style: this.ctaStyleTarget.value };
        if (target === 'url') {
            attrs.href = this.ctaHrefTarget.value.trim();
            if (!isAllowedHref(attrs.href)) {
                return this.fail('invalidLink');
            }
        } else {
            attrs.code = (target === 'product' ? this.ctaProductSelect : this.ctaTaxonSelect)?.getValue() || null;
            if (!PRODUCT_CODE.test(attrs.code ?? '')) {
                return this.fail(target === 'product' ? 'invalidProduct' : 'invalidTaxon');
            }
        }
        this.editor.chain().focus().setCta(attrs).run();

        return true;
    }

    openImage(attrs) {
        this.draftImage = attrs ? { ...attrs } : null;
        this.imageFileTarget.value = '';
        this.imageAltTarget.value = attrs?.alt ?? '';
        this.imageCaptionTarget.value = attrs?.caption ?? '';
        this.imageSizeTarget.value = attrs?.size in IMAGE_SIZES ? attrs.size : 'full';
        this.showImagePreview();
    }

    /** Uploads the chosen file right away, so the dialog can show it. */
    async uploadImage() {
        const [file] = this.imageFileTarget.files ?? [];
        if (file) {
            const stored = await this.upload(file);
            if (stored) {
                this.draftImage = { ...this.draftImage, ...stored };
                this.showImagePreview();
            }
        }
    }

    showImagePreview() {
        const url = this.media?.url(this.draftImage?.path);
        this.imagePreviewTarget.hidden = !url;
        this.imagePreviewTarget.src = url ?? '';
    }

    applyImage() {
        if (this.uploads > 0) {
            return this.fail('uploading');
        }
        if (!IMAGE_PATH.test(this.draftImage?.path ?? '')) {
            return this.fail('invalidImage');
        }
        this.editor.chain().focus().setImage({
            ...this.draftImage,
            alt: this.imageAltTarget.value.trim(),
            caption: this.imageCaptionTarget.value.trim(),
            size: this.imageSizeTarget.value,
        }).run();

        return true;
    }

    openGallery(attrs) {
        this.draftGallery = (attrs?.images ?? []).map((image) => ({ ...image }));
        this.galleryFilesTarget.value = '';
        this.galleryColumnsTarget.value = String(GALLERY_COLUMNS.includes(attrs?.columns) ? attrs.columns : 3);
        this.galleryCaptionTarget.value = attrs?.caption ?? '';
        this.renderGallery();
    }

    async uploadGallery() {
        const files = [...(this.galleryFilesTarget.files ?? [])];
        this.galleryFilesTarget.value = '';
        for (const file of files) {
            const stored = await this.upload(file);
            if (stored) {
                this.draftGallery.push({ path: stored.path, alt: '', width: stored.width, height: stored.height });
                this.renderGallery();
            }
        }
    }

    /** One row per image: its thumbnail, its alt text and a button to take it out. */
    renderGallery() {
        this.galleryListTarget.replaceChildren(...this.draftGallery.map((image, index) => {
            const row = document.createElement('li');
            row.className = 'list-group-item d-flex gap-2 align-items-center';
            const thumbnail = row.appendChild(document.createElement('img'));
            thumbnail.src = this.media?.url(image.path, 'thumbnail') ?? '';
            thumbnail.alt = '';
            thumbnail.className = 'avatar avatar-md';
            const alt = row.appendChild(document.createElement('input'));
            alt.type = 'text';
            alt.className = 'form-control';
            alt.value = image.alt ?? '';
            alt.placeholder = this.labelsValue.alt ?? '';
            alt.setAttribute('aria-label', this.labelsValue.alt ?? '');
            alt.addEventListener('input', () => { this.draftGallery[index].alt = alt.value; });
            const remove = row.appendChild(document.createElement('button'));
            remove.type = 'button';
            remove.className = 'btn btn-ghost-danger';
            remove.textContent = this.labelsValue.remove ?? '×';
            remove.addEventListener('click', () => {
                this.draftGallery.splice(index, 1);
                this.renderGallery();
            });

            return row;
        }));
    }

    applyGallery() {
        if (this.uploads > 0) {
            return this.fail('uploading');
        }
        const images = this.draftGallery
            .filter((image) => IMAGE_PATH.test(image.path ?? ''))
            .map((image) => ({ ...image, alt: (image.alt ?? '').trim() }));
        if (images.length === 0) {
            return this.fail('invalidGallery');
        }
        this.editor.chain().focus().setGallery({
            images,
            columns: Number(this.galleryColumnsTarget.value),
            caption: this.galleryCaptionTarget.value.trim(),
        }).run();

        return true;
    }

    /** Stores a file, telling in the dialog that it is uploading and why it failed. */
    async upload(file) {
        this.uploads += 1;
        this.modalErrorTarget.textContent = this.labelsValue.uploading ?? '';
        try {
            const stored = await this.media.upload(file);
            this.modalErrorTarget.textContent = '';

            return stored;
        } catch (error) {
            this.modalErrorTarget.textContent = error.message || (this.labelsValue.uploadFailed ?? '');

            return null;
        } finally {
            this.uploads -= 1;
        }
    }

    /** Images pasted or dropped on the text are uploaded and added where they landed. */
    dropImages(files, pos, event) {
        if (!this.media || files.length === 0) {
            return false;
        }
        event.preventDefault();
        this.noticeTarget.hidden = true;
        // The first one goes where it landed and each next one after the previous one.
        files.reduce((previous, file, index) => previous.then(async () => {
            try {
                const stored = await this.media.upload(file);
                const content = { type: 'image', attrs: stored };
                if (index > 0) {
                    this.editor.chain().focus().insertContentAt(this.editor.state.selection.to, content).run();
                } else if (pos === null) {
                    this.editor.chain().focus().insertContent(content).run();
                } else {
                    this.editor.chain().focus().insertContentAt(pos, content).run();
                }
            } catch (error) {
                this.noticeTarget.textContent = error.message || (this.labelsValue.uploadFailed ?? '');
                this.noticeTarget.hidden = false;
            }
        }), Promise.resolve());

        return true;
    }

    /** The product field, searched with Tom Select like the autocompletes of Sylius. */
    selectProduct(code) {
        this.productSelect ??= new TomSelect(this.productTarget, {
            valueField: 'code',
            labelField: 'name',
            searchField: ['name', 'code'],
            maxItems: 1,
            load: (query, callback) => { this.catalog.search(query).then(callback, () => callback()); },
            render: { option: renderProduct, item: renderProduct },
        });
        this.productSelect.clear(true);
        if (code) {
            this.catalog.describe(code).then((product) => {
                this.productSelect.addOption(product ?? { code, name: code });
                this.productSelect.setValue(code, true);
            });
        }
    }

    /** A search of the catalog with Tom Select, for one item or for several in the order they are picked. */
    searchSelect(element, catalog, maxItems) {
        return new TomSelect(element, {
            valueField: 'code',
            labelField: 'name',
            searchField: ['name', 'code'],
            maxItems,
            // Several are picked one search after the other.
            clearAfterSelect: maxItems > 1,
            plugins: maxItems > 1 ? ['remove_button'] : [],
            load: (query, callback) => { catalog.search(query).then(callback, () => callback()); },
            render: { option: renderProduct, item: renderProduct },
        });
    }

    /** Shows the codes as chosen, with their names once the catalog describes them. */
    choose(select, catalog, codes) {
        if (!select) {
            return;
        }
        select.clear(true);
        codes.forEach((code) => {
            catalog.describe(code).then((item) => {
                select.addOption(item ?? { code, name: code });
                select.addItem(code, true);
            });
        });
    }

    fail(label) {
        this.modalErrorTarget.textContent = this.labelsValue[label] ?? '';

        return false;
    }

    selectedNode() {
        return this.editor.state.selection.node ?? null;
    }

    firstField() {
        if (this.dialog === 'product') {
            return this.productSelect?.control_input;
        }
        if (this.dialog === 'productGrid') {
            return (this.gridSourceTarget.value === 'taxon' ? this.gridTaxonSelect : this.gridProductsSelect)?.control_input;
        }
        if (this.dialog === 'image' || this.dialog === 'gallery') {
            return this.paneTargets.find((pane) => !pane.hidden)?.querySelector('input[type="file"]');
        }

        return this.paneTargets.find((pane) => !pane.hidden)?.querySelector('input, textarea');
    }

    modal() {
        return window.bootstrap.Modal.getOrCreateInstance(this.modalTarget);
    }
}

function renderProduct(product, escape) {
    const image = product.image ? `<img src="${escape(product.image)}" alt="" class="avatar avatar-xs me-2">` : '';

    return `<div class="d-flex align-items-center">${image}<span>${escape(product.name)}</span><small class="text-secondary ms-2">${escape(product.code)}</small></div>`;
}
