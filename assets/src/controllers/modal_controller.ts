import { Controller } from '@hotwired/stimulus';

/* Open modals, top one last. Only the top one answers Escape. */
const open: HTMLDialogElement[] = [];
let previousOverflow = '';

/* Turns the server-rendered <dialog open> into a real modal dialog: focus stays inside while it is open and
 * returns to what had it, and the page behind does not scroll. */
export default class extends Controller<HTMLDialogElement> {
    static values = {
        closeByEscaping: { type: Boolean, default: true },
        closeByClickingAway: { type: Boolean, default: true },
    };

    declare readonly closeByEscapingValue: boolean;
    declare readonly closeByClickingAwayValue: boolean;

    private opener: HTMLElement | null = null;

    connect() {
        this.opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.element.removeAttribute('open');
        this.element.showModal();

        if (open.length === 0) {
            previousOverflow = document.documentElement.style.overflow;
            document.documentElement.style.overflow = 'hidden';
        }

        open.push(this.element);
        this.element.addEventListener('keydown', this.wrapTab);
    }

    // Native dialogs can send Tab to the browser toolbar at either boundary.
    private readonly wrapTab = (event: KeyboardEvent) => {
        if (event.key !== 'Tab' || event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) return;
        if (open.at(-1) !== this.element) return;
        const targets = [...this.element.querySelectorAll<HTMLElement>(
            'a[href], button, input, select, textarea, summary, [tabindex], [contenteditable="true"]'
        )].filter(el => el.tabIndex >= 0 && !el.matches(':disabled') && !el.closest('[inert]') &&
            el.getClientRects().length && getComputedStyle(el).visibility === 'visible');
        const first = targets[0];
        const last = targets.at(-1);
        if (!first || !last || document.activeElement !== (event.shiftKey ? first : last)) return;
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    };

    disconnect() {
        this.element.removeEventListener('keydown', this.wrapTab);
        const position = open.indexOf(this.element);

        if (position >= 0) {
            open.splice(position, 1);
        }

        if (open.length === 0) {
            document.documentElement.style.overflow = previousOverflow;
        }

        this.element.close();

        if (this.opener?.isConnected) {
            this.opener.focus();
        }

        this.opener = null;
    }

    /* Escape: let the server close it, so its state stays in step. */
    cancel(event: Event) {
        event.preventDefault();

        if (!this.closeByEscapingValue || open[open.length - 1] !== this.element) {
            return;
        }

        this.close();
    }

    /* A click on the backdrop reaches the dialog itself, so only a click outside its box counts. */
    backdrop(event: MouseEvent) {
        if (!this.closeByClickingAwayValue || event.target !== this.element || open[open.length - 1] !== this.element) {
            return;
        }

        const box = this.element.getBoundingClientRect();
        const inside = event.clientX >= box.left && event.clientX <= box.right && event.clientY >= box.top && event.clientY <= box.bottom;

        if (!inside) {
            this.close();
        }
    }

    private close() {
        this.element.querySelector<HTMLElement>('[data-bk-close]')?.click();
    }
}
