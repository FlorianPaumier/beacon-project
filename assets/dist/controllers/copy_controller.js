import { Controller } from '@hotwired/stimulus';
/*
 * Copies a text to the clipboard. The text is a value rendered (and escaped) by the server, never read
 * back from the page. A short message in a polite live region tells screen readers it worked.
 */ export default class extends Controller {
    static targets = [
        'status'
    ];
    static values = {
        text: String,
        copiedLabel: String,
        duration: {
            type: Number,
            default: 2000
        }
    };
    timer;
    disconnect() {
        window.clearTimeout(this.timer);
    }
    async copy() {
        try {
            await window.navigator.clipboard.writeText(this.textValue);
        } catch  {
            // The clipboard can be refused (insecure page, no permission): nothing is announced.
            return;
        }
        this.announce(this.copiedLabelValue);
        window.clearTimeout(this.timer);
        this.timer = window.setTimeout(()=>this.announce(''), this.durationValue);
    }
    announce(message) {
        if (this.hasStatusTarget) {
            this.statusTarget.textContent = message;
        }
    }
}
