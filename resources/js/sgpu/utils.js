import { $ } from './dom';
import { state } from './state';

export function toast(text, ok = true) {
    const t = $('toast');
    t.style.background = ok ? '#166534' : '#991b1b';
    t.textContent = text;
    t.style.display = 'block';
    setTimeout(() => { t.style.display = 'none'; }, 2500);
}

export function msg(id, text, ok = false) {
    const el = $(id);
    el.textContent = text;
    el.className = `msg ${ok ? 'ok' : 'error'}`;
    toast(text, ok);
}

export function table(headers, rows) {
    if (!rows.length) return '<p class="msg">Aucune donnee.</p>';
    return `<table><thead><tr>${headers.map((h) => `<th>${h}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table>`;
}

export function paginate(list, key) {
    const total = Math.max(1, Math.ceil(list.length / state.pageSize));
    if (state.pager[key] > total) state.pager[key] = total;
    const start = (state.pager[key] - 1) * state.pageSize;
    return {
        items: list.slice(start, start + state.pageSize),
        ui: `<div class="pagination">
                <button ${state.pager[key] <= 1 ? 'disabled' : ''} data-page="${key}" data-dir="-1">Precedent</button>
                <span>Page ${state.pager[key]} / ${total}</span>
                <button ${state.pager[key] >= total ? 'disabled' : ''} data-page="${key}" data-dir="1">Suivant</button>
             </div>`,
    };
}
