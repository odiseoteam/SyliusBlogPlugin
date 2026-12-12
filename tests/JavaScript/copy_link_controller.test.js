import { Application } from '@hotwired/stimulus';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import CopyLinkController from '../../assets/shop/controllers/copy_link_controller.js';

let application;

const button = () => document.querySelector('button');
const label = (target) => document.querySelector(`[data-odiseo-blog-copy-link-target="${target}"]`);

beforeEach(async () => {
    document.body.innerHTML = `
        <button type="button" data-controller="odiseo-blog-copy-link" data-odiseo-blog-copy-link-url-value="https://shop.example/en_US/blog/brewing-guide" data-action="odiseo-blog-copy-link#copy" hidden>
            <span data-odiseo-blog-copy-link-target="copyLabel">Copy link</span><span data-odiseo-blog-copy-link-target="copiedLabel" hidden>Link copied</span>
        </button>`;
    application = Application.start();
    application.register('odiseo-blog-copy-link', CopyLinkController);
    await vi.waitFor(() => expect(application.controllers).toHaveLength(1));
});

afterEach(() => {
    application.stop();
    vi.useRealTimers();
    vi.unstubAllGlobals();
    delete document.execCommand;
});

describe('the button that copies the link of an article', () => {
    it('shows only where scripts run', () => {
        expect(button().hidden).toBe(false);
    });

    it('copies the address, says so and goes back after a while', async () => {
        vi.useFakeTimers();
        const writeText = vi.fn(async () => {});
        vi.stubGlobal('navigator', { clipboard: { writeText } });

        button().click();
        await vi.waitFor(() => expect(button().dataset.copied).toBe('true'));

        expect(writeText).toHaveBeenCalledWith('https://shop.example/en_US/blog/brewing-guide');
        expect(label('copyLabel').hidden).toBe(true);
        expect(label('copiedLabel').hidden).toBe(false);

        vi.advanceTimersByTime(2000);
        expect(button().dataset.copied).toBe('false');
        expect(label('copiedLabel').hidden).toBe(true);
    });

    it('copies through a selection where the clipboard is not allowed', async () => {
        vi.stubGlobal('navigator', { clipboard: { writeText: vi.fn(async () => { throw new Error('Not allowed'); }) } });
        let copied = null;
        document.execCommand = vi.fn(() => {
            copied = document.activeElement?.value ?? document.querySelector('textarea')?.value;

            return true;
        });

        button().click();
        await vi.waitFor(() => expect(button().dataset.copied).toBe('true'));

        expect(copied).toBe('https://shop.example/en_US/blog/brewing-guide');
        expect(document.querySelector('textarea')).toBeNull();
    });

    it('says nothing when the link could not be copied', async () => {
        vi.stubGlobal('navigator', {});
        document.execCommand = vi.fn(() => false);

        button().click();
        await vi.waitFor(() => expect(document.execCommand).toHaveBeenCalled());

        expect(button().dataset.copied).toBeUndefined();
        expect(label('copiedLabel').hidden).toBe(true);
    });
});
