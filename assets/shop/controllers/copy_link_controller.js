import { Controller } from '@hotwired/stimulus';

const COPIED_FOR = 2000;

/** The button that copies the address of an article. It stays hidden where scripts don't run. */
export default class extends Controller {
    static targets = ['copyLabel', 'copiedLabel'];
    static values = { url: String };

    connect() {
        this.element.hidden = false;
    }

    disconnect() {
        clearTimeout(this.copiedTimeout);
    }

    async copy() {
        try {
            await navigator.clipboard.writeText(this.urlValue);
        } catch {
            // The clipboard needs HTTPS.
            if (!copyWithSelection(this.urlValue)) {
                return;
            }
        }

        this.showCopied(true);
        clearTimeout(this.copiedTimeout);
        this.copiedTimeout = setTimeout(() => this.showCopied(false), COPIED_FOR);
    }

    showCopied(copied) {
        this.element.dataset.copied = String(copied);
        this.copyLabelTarget.hidden = copied;
        this.copiedLabelTarget.hidden = !copied;
    }
}

function copyWithSelection(text) {
    const field = document.createElement('textarea');
    field.value = text;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.append(field);
    field.select();
    const copied = document.execCommand?.('copy') ?? false;
    field.remove();

    return copied;
}
