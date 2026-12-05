import { Controller } from '@hotwired/stimulus';
/* Left, right, Home and End move between tabs. */ export default class extends Controller {
    move(event) {
        const tabs = [
            ...this.element.querySelectorAll('[role="tab"]')
        ];
        const index = tabs.indexOf(event.target);
        const targets = {
            ArrowLeft: index - 1,
            ArrowRight: index + 1,
            Home: 0,
            End: tabs.length - 1
        };
        const next = targets[event.key];
        if (index < 0 || next === undefined) {
            return;
        }
        event.preventDefault();
        const tab = tabs[(next + tabs.length) % tabs.length];
        tab?.focus();
        tab?.click();
    }
}
