import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';
export default class extends Controller {
    system = window.matchMedia('(prefers-color-scheme: dark)');
    theme = ()=>{
        const select = this.element.querySelector('[data-bk-theme-picker]');
        if (!select) return;
        select.disabled = false;
        const name = select.value === 'system' ? this.system.matches ? 'dark' : 'light' : select.value;
        const url = Array.from(select.options).find((option)=>option.value === name)?.dataset.url;
        const link = document.querySelector('link[data-bk-stylesheet]');
        if (url && link) {
            link.href = url;
            this.element.dataset.bkTheme = name;
        }
    };
    dirty = false;
    warn = (event)=>{
        if (!this.dirty) return;
        event.preventDefault();
        event.returnValue = true;
    };
    track = (event)=>{
        if (!(event.target instanceof Element) || !event.target.closest('[data-bk-editor]')) return;
        this.dirty = true;
    };
    saved = (_html, backend)=>{
        if (backend.response.headers.has('Location')) this.dirty = false;
    };
    palette = this.element.querySelector('[data-bk-palette]');
    searchTimer;
    searchRequest;
    shortcut = (event)=>{
        const dialog = this.palette;
        const input = dialog?.querySelector('input');
        if (!dialog || !input) return;
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (!dialog.open) {
                dialog.showModal();
                input.value = '';
                this.search();
            }
            input.focus();
            return;
        }
        if (!dialog.open || ![
            'ArrowDown',
            'ArrowUp'
        ].includes(event.key)) return;
        const items = [
            input,
            ...dialog.querySelectorAll('a,button')
        ].filter((el)=>el.getClientRects().length);
        const index = items.findIndex((el)=>el === document.activeElement);
        event.preventDefault();
        items[(index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
    };
    recent(term = '') {
        const scope = this.element.dataset.bkScope;
        if (!scope) return [];
        try {
            const key = 'beacon:' + scope + ':recent';
            const stored = JSON.parse(sessionStorage.getItem(key) ?? '[]');
            const terms = Array.isArray(stored) ? stored.filter((s)=>typeof s === 'string') : [];
            if (term) sessionStorage.setItem(key, JSON.stringify([
                term,
                ...terms.filter((s)=>s !== term)
            ].slice(0, 5)));
            return terms.slice(0, 5);
        } catch  {
            return [];
        }
    }
    remember = (event)=>{
        if (event.type === 'submit' || event.target instanceof Element && event.target.closest('[data-hits] a')) {
            this.recent(this.palette?.querySelector('input')?.value.trim());
        }
    };
    cancelSearch = ()=>{
        this.searchRequest?.abort();
        window.clearTimeout(this.searchTimer);
    };
    search = ()=>{
        this.cancelSearch();
        const input = this.palette?.querySelector('input');
        const hits = this.palette?.querySelector('[data-hits]');
        const shortcuts = this.palette?.querySelector('[data-shortcuts]');
        const recent = this.palette?.querySelector('[data-recent]');
        if (!input?.form || !hits || !shortcuts || !recent) return;
        const term = input.value.trim();
        hits.replaceChildren();
        recent.replaceChildren();
        shortcuts.hidden = !!term;
        if (!term) {
            for (const query of this.recent()){
                const button = document.createElement('button');
                button.className = 'bk-btn bk-neutral';
                button.textContent = query;
                button.onclick = ()=>{
                    input.value = query;
                    input.focus();
                    this.search();
                };
                recent.append(button);
            }
            return;
        }
        const url = new URL(input.form.action);
        url.searchParams.set('q', term);
        const request = this.searchRequest = new AbortController();
        this.searchTimer = window.setTimeout(async ()=>{
            try {
                const response = await fetch(url, {
                    signal: request.signal,
                    redirect: 'error'
                });
                if (!response.ok) throw new Error();
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const results = page.querySelector('[data-bk-results]');
                if (!results) throw new Error();
                if (request.signal.aborted) return;
                hits.replaceChildren(...results.childNodes);
            } catch  {
                if (!request.signal.aborted) hits.textContent = hits.dataset.failure ?? '';
            }
        }, 250);
    };
    savedViews() {
        const scope = this.element.dataset.bkScope;
        if (!scope) return;
        const prefix = 'beacon:' + scope + ':';
        const views = this.element.querySelector('[data-views]');
        this.element.querySelector('[data-reset-preferences]')?.addEventListener('click', ()=>{
            try {
                for (const key of Object.keys(localStorage)){
                    if (key.startsWith(prefix)) localStorage.removeItem(key);
                }
                sessionStorage.removeItem(prefix + 'recent');
                window.location.assign(location.pathname);
            } catch  {}
        }, {
            signal: this.listeners.signal
        });
        if (!views) return;
        const key = prefix + 'views:' + views.dataset.views;
        const input = views.querySelector('[data-view-name]');
        const list = views.querySelector('[data-saved-views]');
        if (!input || !list) return;
        const allowed = /^(filter|tableSearch|tableSort|tableDescending|tableSize|tableFilters(?:\[[\w-]*\])+)$/;
        const parameters = (query)=>{
            const result = new URLSearchParams();
            for (const [name, value] of new URLSearchParams(query)){
                if (allowed.test(name) && value.length <= 400) result.append(name, value);
            }
            return result.toString();
        };
        const saved = new Map();
        try {
            const data = JSON.parse(localStorage.getItem(key) ?? '[]');
            if (Array.isArray(data)) {
                for (const row of data.slice(0, 10)){
                    if (Array.isArray(row) && typeof row[0] === 'string' && typeof row[1] === 'string') {
                        saved.set(row[0].slice(0, 48), parameters(row[1]));
                    }
                }
            }
        } catch  {}
        const first = saved.values().next().value;
        if (first && !location.search) {
            location.replace(location.pathname + '?' + first);
            return;
        }
        const render = ()=>{
            list.replaceChildren();
            for (const [name, query] of saved){
                const link = document.createElement('a');
                link.href = location.pathname + '?' + (query || 'filter=');
                link.textContent = name;
                link.className = 'bk-link';
                list.append(link);
            }
        };
        views.querySelector('button[data-save-view]')?.addEventListener('click', ()=>{
            const name = input.value.trim();
            if (!name) {
                input.focus();
                return;
            }
            saved.delete(name);
            const entries = [
                [
                    name,
                    parameters(location.search)
                ],
                ...saved
            ].slice(0, 10);
            try {
                localStorage.setItem(key, JSON.stringify(entries));
                saved.clear();
                for (const [label, query] of entries)saved.set(label, query);
                input.value = '';
                render();
            } catch  {
                input.focus();
            }
        }, {
            signal: this.listeners.signal
        });
        render();
    }
    listeners = new AbortController();
    connect() {
        this.listeners = new AbortController();
        this.savedViews();
        window.addEventListener('keydown', this.shortcut);
        this.palette?.addEventListener('click', this.remember);
        this.palette?.addEventListener('submit', this.remember);
        this.palette?.addEventListener('input', this.search);
        // A queued close can arrive after a keyboard shortcut has reopened the dialog.
        this.palette?.addEventListener('close', ()=>{
            if (!this.palette?.open) this.cancelSearch();
        }, {
            signal: this.listeners.signal
        });
        const editor = this.element.querySelector('[data-bk-editor]')?.closest('[data-controller~="live"]');
        if (editor) {
            const { signal } = this.listeners;
            window.addEventListener('beforeunload', this.warn, {
                signal
            });
            for (const type of [
                'input',
                'change'
            ])this.element.addEventListener(type, this.track, {
                signal
            });
            void getComponent(editor).then((component)=>{
                if (signal.aborted) return;
                component.on('render:started', this.saved);
                signal.addEventListener('abort', ()=>component.off('render:started', this.saved), {
                    once: true
                });
            });
        }
        for (const control of this.element.querySelectorAll('[data-bk-pref]')){
            const saved = this.preference(control);
            if (saved === null) continue;
            if ((control instanceof HTMLDetailsElement || control instanceof HTMLInputElement) && saved !== 'true' && saved !== 'false') continue;
            if (control instanceof HTMLDetailsElement) {
                control.open = saved === 'true' || !!control.querySelector('[aria-current]');
            } else if (control instanceof HTMLInputElement) {
                control.checked = saved === 'true';
            } else if (Array.from(control.options).some((option)=>option.value === saved)) {
                control.value = saved;
            }
        }
        this.theme();
        this.system.addEventListener('change', this.theme);
    }
    disconnect() {
        this.listeners.abort();
        window.removeEventListener('keydown', this.shortcut);
        this.palette?.removeEventListener('click', this.remember);
        this.palette?.removeEventListener('submit', this.remember);
        this.palette?.removeEventListener('input', this.search);
        this.cancelSearch();
        this.dirty = false;
        this.system.removeEventListener('change', this.theme);
    }
    save(event) {
        const control = event.target;
        if (control instanceof HTMLDetailsElement) this.preference(control, String(control.open));
        if (control instanceof HTMLInputElement) this.preference(control, String(control.checked));
        if (control instanceof HTMLSelectElement) {
            this.preference(control, control.value);
            this.theme();
        }
    }
    openRecord(event) {
        if (!(event.currentTarget instanceof HTMLTableRowElement) || !(event.target instanceof Element)) return;
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (event.target.closest('a,button,input,select,textarea,label,details,[contenteditable],[role=button]')) return;
        if (window.getSelection()?.isCollapsed === false) return;
        event.currentTarget.querySelector('[data-bk-record-link]')?.click();
    }
    escape(event) {
        const popup = event.target instanceof Element ? event.target.closest('.bk-toolbar details[open]') : null;
        if (popup instanceof HTMLDetailsElement) {
            popup.open = false;
            popup.querySelector('summary')?.focus();
            return;
        }
        const menu = this.element.querySelector('#bk-menu-toggle');
        if (menu?.checked) {
            menu.checked = false;
            menu.focus();
        }
    }
    preference(control, value) {
        const scope = this.element.dataset.bkScope;
        if (!scope || !control.dataset.bkPref) return null;
        const key = 'beacon:' + scope + ':' + control.dataset.bkPref;
        try {
            if (value === undefined) return localStorage.getItem(key);
            localStorage.setItem(key, value);
        } catch  {
        // Preferences are optional in private browsing.
        }
        return null;
    }
}
