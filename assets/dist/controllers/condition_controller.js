import { Controller } from '@hotwired/stimulus';
/*
 * Shows its element while a field matches a declarative rule, without a round trip. The rule is JSON
 * data, never an expression, and its path is the absolute state path the server resolved. The effect is
 * cosmetic: the element is only given the hidden attribute, so the server still validates and reads
 * every field inside it. The source field is the control in the same .bk-schema marked
 * data-bk-state-path with the rule's path, else the control with exactly that name. Nothing happens,
 * and the element stays visible, outside a .bk-schema or when no such control exists.
 */ export default class extends Controller {
    static values = {
        rule: Object
    };
    root = null;
    onChange = ()=>this.apply();
    connect() {
        this.root = this.element.closest('.bk-schema');
        if (this.root === null) {
            return;
        }
        this.root.addEventListener('input', this.onChange);
        this.root.addEventListener('change', this.onChange);
        // A LiveComponent patch can replace fields without an input event.
        this.root.addEventListener('bk:state-reset', this.onChange);
        this.apply();
    }
    disconnect() {
        this.root?.removeEventListener('input', this.onChange);
        this.root?.removeEventListener('change', this.onChange);
        this.root?.removeEventListener('bk:state-reset', this.onChange);
        this.root = null;
    }
    ruleValueChanged() {
        this.apply();
    }
    apply() {
        if (!this.hasRuleValue || this.root === null) {
            return;
        }
        const sources = this.sources(this.root, this.ruleValue.path);
        if (sources.length === 0) {
            this.element.hidden = false;
            return;
        }
        this.element.hidden = !matches(this.ruleValue, read(sources));
    }
    sources(root, path) {
        const escaped = CSS.escape(path);
        const candidates = [
            `[data-bk-state-path="${escaped}"]`,
            `[name="${escaped}"]`
        ];
        for (const selector of candidates){
            const found = Array.from(root.querySelectorAll(selector)).filter((control)=>!this.element.contains(control));
            if (found.length > 0) {
                return found;
            }
        }
        return [];
    }
}
/** The value a user sees: checkboxes give their state, radios the checked one, multiple selects a list. */ function read(controls) {
    const first = controls[0];
    if (first === undefined) {
        return '';
    }
    if (first.type === 'radio') {
        return controls.find((control)=>control.checked)?.value ?? '';
    }
    if (first.type === 'checkbox') {
        return controls.length > 1 ? controls.filter((control)=>control.checked).map((control)=>control.value) : first.checked;
    }
    if (first instanceof HTMLSelectElement && first.multiple) {
        return Array.from(first.selectedOptions).map((option)=>option.value);
    }
    return first.value;
}
function isTruthy(value) {
    if (Array.isArray(value)) {
        return value.length > 0;
    }
    // As in PHP: an empty string and "0" are falsy.
    return typeof value === 'string' ? value !== '' && value !== '0' : Boolean(value);
}
function matches(rule, value) {
    const given = Array.isArray(value) ? value.map(String) : [
        String(value)
    ];
    switch(rule.comparison){
        case 'equals':
            return given.includes(String(rule.values[0]));
        case 'in':
            return rule.values.some((expected)=>given.includes(String(expected)));
        case 'truthy':
            return isTruthy(value);
        case 'falsy':
            return !isTruthy(value);
        default:
            return true;
    }
}
