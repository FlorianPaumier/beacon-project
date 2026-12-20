import { Controller } from '@hotwired/stimulus';
const formats = {
    rich: {
        bold: [
            '<strong>',
            '</strong>'
        ],
        italic: [
            '<em>',
            '</em>'
        ]
    },
    markdown: {
        bold: [
            '**',
            '**'
        ],
        italic: [
            '_',
            '_'
        ]
    }
};
export default class extends Controller {
    request;
    timer;
    page = 1;
    parentField;
    connect() {
        const select = this.element.querySelector('select');
        const query = this.element.querySelector('input[type=search]');
        if (select?.dataset.bkRelationship && query?.value.trim()) {
            this.search();
        }
        if (!select?.form || !select.dataset.bkParent) return;
        const name = select.name.replace(/\[[^\]]+\](\[\])?$/, '[' + select.dataset.bkParent + ']');
        const parent = select.form.elements.namedItem(name);
        if (!(parent instanceof HTMLInputElement || parent instanceof HTMLSelectElement)) return;
        this.parentField = parent;
        parent.addEventListener('change', this.reset);
    }
    reset = ()=>{
        const select = this.element.querySelector('select');
        if (!select) return;
        select.value = '';
        select.dispatchEvent(new Event('change', {
            bubbles: true
        }));
        this.search();
    };
    disconnect() {
        this.parentField?.removeEventListener('change', this.reset);
        this.cancel();
    }
    cancel() {
        this.request?.abort();
        window.clearTimeout(this.timer);
    }
    search() {
        this.cancel();
        this.page = 1;
        const more = this.element.querySelector('[data-more]');
        if (more) more.hidden = true;
        this.timer = window.setTimeout(()=>this.more(), 250);
    }
    more() {
        return this.load();
    }
    create(event) {
        const button = event.currentTarget;
        if (button instanceof HTMLButtonElement && button.dataset.token) {
            this.cancel();
            void this.load(button.dataset.token);
        }
    }
    async load(token) {
        const select = this.element.querySelector('select');
        const search = this.element.querySelector('input[type=search]');
        const more = this.element.querySelector('[data-more]');
        const status = this.element.querySelector('[data-related-error]');
        if (!select?.dataset.bkRelationship || !search || !more || !status) return;
        const url = new URL(select.dataset.bkRelationship, location.origin);
        if (url.origin !== location.origin) return;
        if (select.dataset.bkParent && !this.parentField?.value) return;
        if (this.parentField) url.searchParams.set('parent', this.parentField.value);
        if (token && !search.value.trim()) return;
        if (!token) url.searchParams.set('q', search.value);
        url.searchParams.set('page', String(this.page));
        this.request?.abort();
        const request = this.request = new AbortController();
        more.hidden = true;
        status.textContent = '';
        try {
            const response = await fetch(url, {
                signal: request.signal,
                redirect: 'error',
                method: token ? 'POST' : 'GET',
                body: token ? new URLSearchParams({
                    _token: token,
                    label: search.value.trim()
                }) : undefined
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request.signal.aborted) return;
            if (token) {
                const created = data.options[0];
                if (!created) throw new Error();
                select.add(new Option(created.label + ' (#' + created.id + ')', created.id, false, true));
                select.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
                return;
            }
            if (this.page === 1) {
                for (const option of [
                    ...select.options
                ]){
                    if (option.value && !option.selected) option.remove();
                }
            }
            const known = new Set([
                ...select.options
            ].map((option)=>option.value));
            for (const { id, label } of data.options){
                if (!known.has(id)) select.add(new Option(label + ' (#' + id + ')', id));
            }
            more.textContent = more.dataset.more ?? '';
            more.hidden = !data.more;
            this.page++;
        } catch  {
            if (request.signal.aborted) return;
            status.textContent = status.dataset.relatedError ?? '';
            if (!token) {
                more.textContent = more.dataset.retry ?? '';
                more.hidden = false;
            }
        }
    }
    filter(event) {
        const search = event.target;
        const select = this.element.querySelector('select');
        if (!(search instanceof HTMLInputElement) || !select) return;
        const query = search.value.trim().toLocaleLowerCase();
        for (const option of select.options){
            option.hidden = !!option.value && !option.text.toLocaleLowerCase().includes(query);
        }
    }
    format(event) {
        const field = this.element.querySelector('textarea');
        const button = event.currentTarget;
        if (!field || field.disabled || field.readOnly || !(button instanceof HTMLElement)) return;
        const adapter = field.dataset.bkEditorKind === 'rich' ? formats.rich : formats.markdown;
        const [open, close] = button.dataset.format === 'bold' ? adapter.bold : adapter.italic;
        const start = field.selectionStart;
        const selected = field.value.slice(start, field.selectionEnd);
        field.setRangeText(open + selected + close);
        field.focus();
        field.setSelectionRange(start + open.length, start + open.length + selected.length);
        field.dispatchEvent(new Event('input', {
            bubbles: true
        }));
    }
}
