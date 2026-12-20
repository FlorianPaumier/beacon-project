import { Controller } from '@hotwired/stimulus';

export default class extends Controller<HTMLElement> {
    private get file() { return this.element.querySelector<HTMLInputElement>('input[type=file]')!; }
    private get model() { return this.element.querySelector<HTMLInputElement>('input[type=hidden]')!; }
    private get rows() { return this.element.querySelector<HTMLElement>('[data-live-ignore]')!; }
    private form: HTMLFormElement | null = null;
    private readonly active = new Set<XMLHttpRequest>();
    private readonly previews = new Set<string>();

    connect() {
        this.element.addEventListener('change', this.choose);
        this.form = this.element.closest('form');
        this.form?.addEventListener('submit', this.guard, true);
        this.form?.addEventListener('click', this.guard, true);
        if (!this.rows.children.length) {
            this.model.value.split(',').filter(Boolean).forEach((ref, index) => this.row(String(index + 1), ref));
        }
        this.update();
        if (this.file.files?.length) this.file.dispatchEvent(new Event('change', { bubbles: true }));
    }

    disconnect() {
        this.element.removeEventListener('change', this.choose);
        this.form?.removeEventListener('submit', this.guard, true);
        this.form?.removeEventListener('click', this.guard, true);
        this.form = null;
        for (const request of this.active) request.abort();
        for (const preview of this.previews) URL.revokeObjectURL(preview);
        this.active.clear();
        this.previews.clear();
    }

    private readonly guard = (event: Event) => {
        if (event.type === 'click' && !(event.target instanceof Element && event.target.closest('[data-bk-save]'))) return;
        if (this.active.size || this.element.querySelector('[data-failed]')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    };

    private readonly choose = (event: Event) => {
        if (event.target !== this.file) return;
        event.stopPropagation();
        for (const file of Array.from(this.file.files ?? [])) {
            if (this.rows.children.length >= Number(this.element.dataset.limit)) break;
            const row = this.row(file.name);
            if (['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
                const image = new Image(64, 64);
                image.alt = file.name;
                image.src = URL.createObjectURL(file);
                this.previews.add(image.src);
                row.prepend(image);
            }
            this.send(row, file);
        }
        this.file.value = '';
    };

    private row(name: string, reference = '') {
        const row = document.createElement('div');
        row.className = 'bk-row';
        row.dataset.reference = reference;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'bk-btn bk-neutral';
        remove.textContent = this.element.dataset.remove ?? '';
        remove.disabled = this.model.disabled;
        remove.onclick = () => row.dataset.reference ? this.send(row) : this.remove(row);
        row.append(document.createTextNode(name), remove);
        this.rows.append(row);
        return row;
    }

    private remove(row: HTMLElement) {
        const preview = row.querySelector('img')?.src;
        if (preview) {
            URL.revokeObjectURL(preview);
            this.previews.delete(preview);
        }
        row.remove();
        this.update();
    }

    private send(row: HTMLElement, file?: File) {
        const request = new XMLHttpRequest();
        const data = new FormData();
        data.set('_token', this.element.dataset.token ?? '');
        if (file) data.set('file', file);
        else data.set('remove', row.dataset.reference ?? '');
        const progress = document.createElement('progress');
        progress.max = 1;
        const remove = row.querySelector('button')!;
        remove.disabled = true;
        row.append(progress);
        request.open('POST', this.element.dataset.url!);
        request.responseType = 'json';
        request.upload.onprogress = event => {
            if (event.lengthComputable) progress.value = event.loaded / event.total;
        };
        request.onloadend = () => {
            if (!this.active.delete(request) || !row.isConnected) return;
            progress.remove();
            remove.disabled = false;
            const ref = request.response?.reference;
            if (request.status === 200 && (!file || (typeof ref === 'string' && /^[a-f0-9]{48}$/.test(ref)))) {
                if (!file) return this.remove(row);
                row.dataset.reference = ref;
            } else {
                const retry = document.createElement('button');
                retry.type = 'button';
                retry.className = 'bk-btn bk-neutral';
                retry.dataset.failed = '';
                retry.textContent = this.element.dataset.retry ?? '';
                retry.onclick = () => { retry.remove(); this.send(row, file); };
                if (!file) remove.disabled = true;
                row.append(retry);
            }
            this.update();
        };
        this.active.add(request);
        this.update();
        request.send(data);
    }

    private update() {
        this.file.disabled = this.model.disabled || this.rows.children.length >= Number(this.element.dataset.limit);
        const value = Array.from(this.rows.children, row => (row as HTMLElement).dataset.reference).filter(Boolean).join(',');
        if (value !== this.model.value) {
            this.model.value = value;
            this.model.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }
}
