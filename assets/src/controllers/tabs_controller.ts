import { Controller } from '@hotwired/stimulus';

/*
 * Left, right, Home and End move between tabs (up and down too, in a vertical list). In a right-to-left
 * page the horizontal arrows are mirrored: right goes to the previous tab. Click shows the
 * panel a tab controls. The server renders every panel: this only chooses the visible one.
 *
 * With a storage key, the selected tab is remembered in the browser. With a query parameter, it is
 * kept in the address, and a link carrying it opens that tab. Both are matched against the tabs the
 * server rendered (their data-key): a key that names no tab is ignored.
 */
export default class extends Controller<HTMLElement> {
    static values = { storageKey: String, queryParam: String };

    declare readonly storageKeyValue: string;
    declare readonly hasStorageKeyValue: boolean;
    declare readonly queryParamValue: string;
    declare readonly hasQueryParamValue: boolean;

    connect(): void {
        const key = this.fromQuery() ?? this.fromStorage();
        const tab = key === null ? undefined : this.tabs().find((candidate) => candidate.dataset.key === key);

        if (tab) {
            this.show(tab);
        }
    }

    move(event: KeyboardEvent) {
        const tabs = this.tabs();
        const index = tabs.indexOf(event.target as HTMLElement);
        const vertical = this.element.getAttribute('aria-orientation') === 'vertical';
        const rtl = !vertical && window.getComputedStyle(this.element).direction === 'rtl';
        const targets: Record<string, number> = {
            ArrowLeft: rtl ? index + 1 : index - 1,
            ArrowRight: rtl ? index - 1 : index + 1,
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

        this.show(selected);
        this.remember(selected.dataset.key);
    }

    private tabs(): HTMLElement[] {
        return [...this.element.querySelectorAll<HTMLElement>('[role="tab"]')];
    }

    private show(selected: HTMLElement): void {
        for (const tab of this.tabs()) {
            const on = tab === selected;
            tab.setAttribute('aria-selected', String(on));
            tab.tabIndex = on ? 0 : -1;
            const panel = tab.getAttribute('aria-controls');

            if (panel) {
                document.getElementById(panel)?.toggleAttribute('hidden', !on);
            }
        }
    }

    private fromQuery(): string | null {
        return this.hasQueryParamValue ? new URL(window.location.href).searchParams.get(this.queryParamValue) : null;
    }

    private fromStorage(): string | null {
        if (!this.hasStorageKeyValue) {
            return null;
        }

        try {
            return window.localStorage.getItem(this.storageKeyValue);
        } catch {
            // Storage can be blocked: the tabs then start as the server rendered them.
            return null;
        }
    }

    private remember(key: string | undefined): void {
        if (key === undefined) {
            return;
        }

        if (this.hasStorageKeyValue) {
            try {
                window.localStorage.setItem(this.storageKeyValue, key);
            } catch {
                // Nothing to do: the tab is only not remembered.
            }
        }

        if (this.hasQueryParamValue) {
            const url = new URL(window.location.href);
            url.searchParams.set(this.queryParamValue, key);
            window.history.replaceState(window.history.state, '', url);
        }
    }
}
