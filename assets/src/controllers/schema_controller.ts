import { Controller } from '@hotwired/stimulus';

const NATIVE_INVALID = 'input:invalid, select:invalid, textarea:invalid';

/*
 * Reveals what a failed submit hides. On bk:validation-failed it finds the first invalid control,
 * tells its ancestors to open (bk:reveal), then scrolls to it and focuses it. A native invalid
 * event on a control inside a closed container does the same reveal, without moving focus.
 */
export default class extends Controller<HTMLElement> {
    private readonly onFailed = (): void => this.revealFirstInvalid();
    private readonly onInvalid = (event: Event): void => {
        if (event.target instanceof Element) {
            this.reveal(event.target);
        }
    };

    private readonly errors = new MutationObserver(() => {
        if (this.element.querySelector('[aria-invalid="true"]')) this.revealFirstInvalid();
    });

    private readonly step = (event: Event): void => {
        const button = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-bk-step]') : null;
        const panel = button?.closest<HTMLElement>('[role="tabpanel"]');
        if (!button || !panel || panel.closest('.bk-schema') !== this.element) return;
        const forward = button.dataset.bkStep === '1';
        const invalid = panel.querySelector<HTMLInputElement>(NATIVE_INVALID);
        if (forward && invalid) {
            invalid.reportValidity();
            return;
        }
        const next = forward ? panel.nextElementSibling : panel.previousElementSibling;
        const tab = document.getElementById(next?.getAttribute('aria-labelledby') ?? '');
        tab?.click();
        tab?.focus();
    };

    connect(): void {
        this.element.addEventListener('click', this.step);
        this.errors.observe(this.element, { attributes: true, attributeFilter: ['aria-invalid'], subtree: true });
        if (this.element.querySelector('[aria-invalid="true"]')) queueMicrotask(this.onFailed);
        this.element.addEventListener('bk:validation-failed', this.onFailed);
        // invalid does not bubble: capture it.
        this.element.addEventListener('invalid', this.onInvalid, true);
    }

    disconnect(): void {
        this.errors.disconnect();
        this.element.removeEventListener('click', this.step);
        this.element.removeEventListener('bk:validation-failed', this.onFailed);
        this.element.removeEventListener('invalid', this.onInvalid, true);
    }

    revealFirstInvalid(): void {
        const target = this.element.querySelector<HTMLElement>('[aria-invalid="true"]')
            ?? this.element.querySelector<HTMLElement>(NATIVE_INVALID);
        if (target === null) {
            return;
        }

        this.reveal(target);
        target.scrollIntoView({ block: 'center' });
        target.focus({ preventScroll: true });
    }

    reveal(target: Element): void {
        for (let node = target.parentElement; node !== null; node = node.parentElement) {
            if (node.hidden && node.getAttribute('role') === 'tabpanel') {
                document.getElementById(node.getAttribute('aria-labelledby') ?? '')?.click();
            }
            node.dispatchEvent(new CustomEvent('bk:reveal'));
        }
    }
}
