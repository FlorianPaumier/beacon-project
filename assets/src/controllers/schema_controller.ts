import { Controller } from '@hotwired/stimulus';

const INVALID = '[aria-invalid="true"], input:invalid, select:invalid, textarea:invalid';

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

    connect(): void {
        this.element.addEventListener('bk:validation-failed', this.onFailed);
        // invalid does not bubble: capture it.
        this.element.addEventListener('invalid', this.onInvalid, true);
    }

    disconnect(): void {
        this.element.removeEventListener('bk:validation-failed', this.onFailed);
        this.element.removeEventListener('invalid', this.onInvalid, true);
    }

    revealFirstInvalid(): void {
        const target = this.element.querySelector<HTMLElement>(INVALID);
        if (target === null) {
            return;
        }

        this.reveal(target);
        target.scrollIntoView({ block: 'center' });
        target.focus({ preventScroll: true });
    }

    reveal(target: Element): void {
        for (let node = target.parentElement; node !== null; node = node.parentElement) {
            node.dispatchEvent(new CustomEvent('bk:reveal'));
        }
    }
}
