import { Controller } from '@hotwired/stimulus';

/* Turns the server-rendered <dialog open> into a real modal dialog. */
export default class extends Controller<HTMLDialogElement> {
    connect() {
        this.element.removeAttribute('open');
        this.element.showModal();
    }

    disconnect() {
        this.element.close();
    }

    /* Escape: let the server close it, so its state stays in step. */
    cancel(event: Event) {
        event.preventDefault();
        this.element.querySelector<HTMLElement>('[data-bk-close]')?.click();
    }
}
