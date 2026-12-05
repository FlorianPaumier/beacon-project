import { Controller } from '@hotwired/stimulus';

/* Blocks the activation of elements marked aria-disabled inside it. They stay focusable, so a tooltip can
 * explain why they are disabled, but a click, Enter or Space does nothing. */
export default class extends Controller {
    private readonly guard = (event: Event) => {
        if (event instanceof KeyboardEvent && event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const target = event.target instanceof Element ? event.target.closest('[aria-disabled="true"]') : null;

        if (target !== null && this.element.contains(target)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    };

    connect() {
        // Capturing: the guard runs before the handlers of the disabled element and of its parents.
        this.element.addEventListener('click', this.guard, true);
        this.element.addEventListener('keydown', this.guard, true);
    }

    disconnect() {
        this.element.removeEventListener('click', this.guard, true);
        this.element.removeEventListener('keydown', this.guard, true);
    }
}
