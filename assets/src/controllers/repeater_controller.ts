import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';

export default class extends Controller<HTMLElement> {
    static targets = ['rows', 'prototype', 'add'];
    static values = { name: String, limit: Number };

    declare readonly rowsTarget: HTMLElement;
    declare readonly prototypeTarget: HTMLTemplateElement;
    declare readonly addTarget: HTMLButtonElement;
    declare readonly hasAddTarget: boolean;
    declare readonly nameValue: string;
    declare readonly limitValue: number;

    private readonly edit = (event: Event) => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-beacon-row]')) return;
        // Keep structural changes and field edits in a single LiveComponent model.
        event.stopPropagation();
        this.changed();
    };

    connect(): void {
        this.element.addEventListener('input', this.edit);
        this.element.addEventListener('change', this.edit);
        this.updateButtons();
    }

    disconnect(): void {
        this.element.removeEventListener('input', this.edit);
        this.element.removeEventListener('change', this.edit);
    }

    add(): void {
        if (this.rowsTarget.children.length >= this.limitValue) {
            return;
        }

        const key = crypto.randomUUID();
        const template = document.createElement('template');
        template.innerHTML = this.prototypeTarget.innerHTML.replaceAll('__name__', key);
        const row = template.content.firstElementChild;
        this.rowsTarget.append(template.content);
        row?.querySelector<HTMLElement>('input, select, textarea')?.focus();
        this.changed();
    }

    remove(event: Event): void {
        const row = this.row(event);
        const next = row?.nextElementSibling ?? row?.previousElementSibling;
        row?.remove();
        this.changed();
        (next?.querySelector<HTMLElement>('input, select, textarea') ?? this.addTarget).focus();
    }

    move(event: Event): void {
        const row = this.row(event);
        if (!row || !(event.currentTarget instanceof HTMLButtonElement)) {
            return;
        }
        const button = event.currentTarget;
        const sibling = button.dataset.direction === 'up' ? row.previousElementSibling : row.nextElementSibling;
        if (sibling) {
            if (button.dataset.direction === 'up') {
                sibling.before(row);
            } else {
                sibling.after(row);
            }
        }
        this.changed();
        row.querySelector<HTMLElement>('input, select, textarea')?.focus();
    }

    private row(event: Event): HTMLElement | null {
        return event.currentTarget instanceof HTMLElement ? event.currentTarget.closest('[data-beacon-row]') : null;
    }

    private updateButtons(): void {
        if (!this.hasAddTarget) return;
        this.addTarget.disabled = this.rowsTarget.children.length >= this.limitValue;
        const rows = Array.from(this.rowsTarget.children);
        rows.forEach((row, index) => {
            const up = row.querySelector<HTMLButtonElement>('[data-direction="up"]');
            const down = row.querySelector<HTMLButtonElement>('[data-direction="down"]');
            if (up) up.disabled = index === 0;
            if (down) down.disabled = index === rows.length - 1;
        });
    }

    private changed(): void {
        this.updateButtons();
        const live = this.element.closest('[data-controller~="live"]');
        const form = this.element.closest('form');
        if (!live || !form) {
            return;
        }

        const values: Record<string, Record<string, string | string[]>> = Object.create(null);
        for (const row of this.rowsTarget.children) {
            if (row instanceof HTMLElement && row.dataset.beaconRow) {
                values[row.dataset.beaconRow] = Object.create(null);
            }
        }
        const prefix = this.nameValue + '[';
        for (const [name, value] of new FormData(form)) {
            if (typeof value !== 'string' || !name.startsWith(prefix)) continue;
            const keys = name.slice(prefix.length).match(/^([\w-]+)\]\[([\w-]+)\](\[\])?$/);
            const row = keys?.[1];
            const field = keys?.[2];
            const fields = row && values[row];
            if (!fields || !field) continue;
            const previous = fields[field];
            fields[field] = keys?.[3] ? [...(Array.isArray(previous) ? previous : []), value] : value;
        }
        const model = this.nameValue.replaceAll('[', '.').replaceAll(']', '');
        void getComponent(live).then(component => component.set(model, values));
    }
}
