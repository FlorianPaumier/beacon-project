import { Controller } from '@hotwired/stimulus';

/* Left, right, Home and End move between tabs (up and down too, in a vertical list). Click shows the panel a tab controls. */
export default class extends Controller {
    move(event: KeyboardEvent) {
        const tabs = [...this.element.querySelectorAll<HTMLElement>('[role="tab"]')];
        const index = tabs.indexOf(event.target as HTMLElement);
        const vertical = this.element.getAttribute('aria-orientation') === 'vertical';
        const targets: Record<string, number> = {
            ArrowLeft: index - 1,
            ArrowRight: index + 1,
            Home: 0,
            End: tabs.length - 1,
            ...(vertical ? { ArrowUp: index - 1, ArrowDown: index + 1 } : {}),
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

    /* Server-rendered tabs: every panel is in the page, this only chooses the visible one. */
    select(event: Event) {
        const selected = event.currentTarget as HTMLElement;

        for (const tab of this.element.querySelectorAll<HTMLElement>('[role="tab"]')) {
            const on = tab === selected;
            tab.setAttribute('aria-selected', String(on));
            tab.tabIndex = on ? 0 : -1;
            const panel = tab.getAttribute('aria-controls');

            if (panel) {
                document.getElementById(panel)?.toggleAttribute('hidden', !on);
            }
        }
    }
}
