import { Application } from '@hotwired/stimulus';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import SharePreviewController from '../../assets/admin/controllers/share_preview_controller.js';

let application;

const find = (target) => document.querySelector(`[data-odiseo-blog-share-preview-target="${target}"]`);
const show = () => document.querySelector('.modal').dispatchEvent(new Event('show.bs.modal'));
const answer = (body, ok = true) => ({ ok, json: async () => body });

beforeEach(async () => {
    document.documentElement.lang = 'en_US';
    document.body.innerHTML = `
        <div class="modal" data-controller="odiseo-blog-share-preview" data-odiseo-blog-share-preview-expires-value="Until %date%." data-action="show.bs.modal->odiseo-blog-share-preview#load">
            <select data-odiseo-blog-share-preview-target="place" data-action="odiseo-blog-share-preview#load"><option value="/admin/blog/articles/1/preview/WEB/en_US/link">Web</option></select>
            <select data-odiseo-blog-share-preview-target="days" data-action="odiseo-blog-share-preview#load"><option value="1">1</option><option value="7" selected>7</option></select>
            <input data-odiseo-blog-share-preview-target="link">
            <button data-odiseo-blog-share-preview-target="copy" data-action="odiseo-blog-share-preview#copy" disabled>
                <span data-odiseo-blog-share-preview-target="copyLabel">Copy</span><span data-odiseo-blog-share-preview-target="copiedLabel" hidden>Copied</span>
            </button>
            <div data-odiseo-blog-share-preview-target="expiration"></div>
            <div data-odiseo-blog-share-preview-target="error" hidden></div>
        </div>`;
    application = Application.start();
    application.register('odiseo-blog-share-preview', SharePreviewController);
    await vi.waitFor(() => expect(application.controllers).toHaveLength(1));
});

afterEach(() => {
    application.stop();
    vi.unstubAllGlobals();
});

describe('the dialog that shares a preview', () => {
    it('asks for a link when it opens, and says when it expires', async () => {
        const fetch = vi.fn(async () => answer({ url: 'https://shop.example/preview/POST', expiresAt: '2026-06-08T12:00:00+00:00' }));
        vi.stubGlobal('fetch', fetch);

        show();

        await vi.waitFor(() => expect(find('link').value).toBe('https://shop.example/preview/POST'));
        expect(fetch.mock.calls[0][0].pathname).toBe('/admin/blog/articles/1/preview/WEB/en_US/link');
        expect(fetch.mock.calls[0][0].searchParams.get('days')).toBe('7');
        expect(find('expiration').textContent).toMatch(/^Until June \d, 2026/);
        expect(find('copy').disabled).toBe(false);
    });

    it('completes the link of a channel without a host', async () => {
        vi.stubGlobal('fetch', async () => answer({ url: '/en_US/blog/preview/POST', expiresAt: '2026-06-08T12:00:00+00:00' }));

        show();

        await vi.waitFor(() => expect(find('link').value).toBe(`${window.location.origin}/en_US/blog/preview/POST`));
    });

    it('keeps the last link asked for, whichever arrives last', async () => {
        const answers = [];
        vi.stubGlobal('fetch', () => new Promise((resolve) => answers.push(resolve)));

        show();
        find('days').value = '1';
        find('days').dispatchEvent(new Event('change'));
        answers[1](answer({ url: 'https://shop.example/second', expiresAt: '2026-06-08T12:00:00+00:00' }));
        await vi.waitFor(() => expect(find('link').value).toBe('https://shop.example/second'));
        answers[0](answer({ url: 'https://shop.example/first', expiresAt: '2026-06-08T12:00:00+00:00' }));
        await new Promise((resolve) => setTimeout(resolve));

        expect(find('link').value).toBe('https://shop.example/second');
    });

    it('says so when there is no link', async () => {
        vi.stubGlobal('fetch', async () => answer({}, false));

        show();

        await vi.waitFor(() => expect(find('error').hidden).toBe(false));
        expect(find('link').value).toBe('');
        expect(find('copy').disabled).toBe(true);
    });

    it('copies the link', async () => {
        const writeText = vi.fn(async () => {});
        vi.stubGlobal('fetch', async () => answer({ url: 'https://shop.example/preview/POST', expiresAt: '2026-06-08T12:00:00+00:00' }));
        vi.stubGlobal('navigator', { clipboard: { writeText } });
        show();
        await vi.waitFor(() => expect(find('copy').disabled).toBe(false));

        find('copy').click();

        await vi.waitFor(() => expect(find('copiedLabel').hidden).toBe(false));
        expect(writeText).toHaveBeenCalledWith('https://shop.example/preview/POST');
        expect(find('copyLabel').hidden).toBe(true);
    });
});
