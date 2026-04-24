import '../css/sgpu.css';
import { renderShell } from './sgpu/render';
import { state } from './sgpu/state';
import { bindEvents } from './sgpu/events';
import { refreshAll } from './sgpu/loaders';

bindEvents();
renderShell();

if (state.token) {
    refreshAll().catch(() => {
        state.token = '';
        localStorage.removeItem('sgpu_token');
        renderShell();
    });
}
