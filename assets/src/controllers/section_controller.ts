import { Controller } from '@hotwired/stimulus';

/*
 * Collapses a section. The toggle is a real button: it carries aria-expanded and aria-controls,
 * and the content is hidden with the hidden attribute. A section opens itself when a bk:reveal
 * event reaches it, so an invalid field is never left inside a closed section. With a storage
 * key, the open state is remembered in the browser.
 */
export default class extends Controller<HTMLElement> {
    static targets = ['toggle', 'content'];
    static values = { collapsed: Boolean, storageKey: String };

    declare readonly toggleTarget: HTMLButtonElement;
    declare readonly contentTarget: HTMLElement;
    declare readonly hasToggleTarget: boolean;
    declare readonly hasContentTarget: boolean;
    declare collapsedValue: boolean;
    declare readonly storageKeyValue: string;
    declare readonly hasStorageKeyValue: boolean;

    private initialCollapsed = false;
    private readonly reveal = (): void => this.expand();
    private readonly reset = (): void => {
        this.collapsedValue = this.initialCollapsed;
    };

    connect(): void {
        this.initialCollapsed = this.collapsedValue;

        const stored = this.read();
        if (stored !== null) {
            this.collapsedValue = stored;
        }

        this.element.addEventListener('bk:reveal', this.reveal);
        window.addEventListener('bk:state-reset', this.reset);
    }

    disconnect(): void {
        this.element.removeEventListener('bk:reveal', this.reveal);
        window.removeEventListener('bk:state-reset', this.reset);
    }

    toggle(): void {
        this.collapsedValue = !this.collapsedValue;
        this.write();
    }

    expand(): void {
        if (this.collapsedValue) {
            this.collapsedValue = false;
            this.write();
        }
    }

    collapsedValueChanged(): void {
        if (!this.hasToggleTarget || !this.hasContentTarget) {
            return;
        }

        this.toggleTarget.setAttribute('aria-expanded', this.collapsedValue ? 'false' : 'true');
        this.contentTarget.hidden = this.collapsedValue;
    }

    private read(): boolean | null {
        if (!this.hasStorageKeyValue) {
            return null;
        }

        try {
            const stored = window.localStorage.getItem(this.storageKeyValue);

            return stored === null ? null : stored === 'collapsed';
        } catch {
            // Storage can be blocked: the section then starts as the server rendered it.
            return null;
        }
    }

    private write(): void {
        if (!this.hasStorageKeyValue) {
            return;
        }

        try {
            window.localStorage.setItem(this.storageKeyValue, this.collapsedValue ? 'collapsed' : 'expanded');
        } catch {
            // Nothing to do: the state is only not remembered.
        }
    }
}
