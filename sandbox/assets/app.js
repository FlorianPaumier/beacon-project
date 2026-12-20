import { startStimulusApp } from '@symfony/stimulus-bundle';
import { session } from '@hotwired/turbo';

session.drive = false;
document.addEventListener('turbo:load', () => {
    document.body.dataset.turbo = 'false';
    const menu = document.getElementById('bk-panel-menu');
    if (menu && !document.querySelector('[data-bk-editor]')) menu.dataset.turbo = 'true';
});
startStimulusApp();
