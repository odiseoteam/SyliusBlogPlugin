// Built by sylius/test-application as plugin-admin-entry.
import { Controller } from '@hotwired/stimulus';

const COPIED_FOR = 2000;

/** The dialog that gives a link to the preview of an article. */
export default class extends Controller {
    static targets = ['place', 'days', 'link', 'copy', 'copyLabel', 'copiedLabel', 'expiration', 'error'];
    static values = { expires: String };

    disconnect() {
        clearTimeout(this.copiedTimeout);
    }

    async load() {
        // Only the last link asked for counts.
        const request = (this.request = {});
        this.linkTarget.value = '';
        this.expirationTarget.textContent = '';
        this.errorTarget.hidden = true;
        this.copyTarget.disabled = true;
        this.showCopied(false);

        let preview = null;
        try {
            const address = new URL(this.placeTarget.value, window.location.href);
            address.searchParams.set('days', this.daysTarget.value);
            const response = await fetch(address, { headers: { Accept: 'application/json' } });
            preview = response.ok ? await response.json() : null;
        } catch {
            preview = null;
        }

        if (request !== this.request) {
            return;
        }
        if (!preview?.url) {
            this.errorTarget.hidden = false;

            return;
        }

        // A channel without a host gives only the path.
        this.linkTarget.value = new URL(preview.url, window.location.href).href;
        this.expirationTarget.textContent = this.expiresValue.replace('%date%', formatDate(preview.expiresAt));
        this.copyTarget.disabled = false;
    }

    async copy() {
        this.linkTarget.select();
        try {
            await navigator.clipboard.writeText(this.linkTarget.value);
        } catch {
            // The clipboard needs HTTPS.
            if (!document.execCommand?.('copy')) {
                return;
            }
        }

        this.showCopied(true);
        clearTimeout(this.copiedTimeout);
        this.copiedTimeout = setTimeout(() => this.showCopied(false), COPIED_FOR);
    }

    showCopied(copied) {
        this.copyLabelTarget.hidden = copied;
        this.copiedLabelTarget.hidden = !copied;
    }
}

function formatDate(date) {
    const language = document.documentElement.lang.replaceAll('_', '-') || undefined;

    return new Intl.DateTimeFormat(language, { dateStyle: 'long', timeStyle: 'short' }).format(new Date(date));
}
