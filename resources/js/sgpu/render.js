import { $ } from './dom';
import { state } from './state';
import { paginate, table } from './utils';

export function getAllowedTabs(role) {
    if (role === 'administration') {
        return ['dashboard', 'users', 'annonces', 'academique', 'inscriptions', 'edt'];
    }

    if (role === 'professeur') {
        return ['dashboard', 'notes', 'contenus', 'presences'];
    }

    return ['dashboard', 'notes', 'annonces', 'edt'];
}

export function setTab(name) {
    const allowed = state.user ? getAllowedTabs(state.user.role) : [];
    const target = allowed.includes(name) ? name : (allowed[0] || 'dashboard');

    ['dashboard', 'users', 'annonces', 'academique', 'inscriptions', 'notes', 'contenus', 'presences', 'edt']
        .forEach((t) => $(`tab-${t}`).classList.toggle('hidden', t !== name));
    ['dashboard', 'users', 'annonces', 'academique', 'inscriptions', 'notes', 'contenus', 'presences', 'edt']
        .forEach((t) => $(`tab-${t}`).classList.toggle('hidden', t !== target));
    document.querySelectorAll('.sidebar button[data-tab]').forEach((b) => b.classList.toggle('active', b.dataset.tab === target));
}

export function renderShell() {
    $('authWrap').classList.toggle('hidden', !!state.user);
    $('appWrap').classList.toggle('hidden', !state.user);
    if (!state.user) return;
    $('welcome').textContent = `Bienvenue ${state.user.name}`;
    $('role').textContent = `Role: ${state.user.role}`;
    const allowedTabs = getAllowedTabs(state.user.role);
    document.querySelectorAll('.sidebar button[data-tab]').forEach((b) => {
        b.classList.toggle('hidden', !allowedTabs.includes(b.dataset.tab));
    });

    const active = document.querySelector('.sidebar button[data-tab].active');
    if (!active || !allowedTabs.includes(active.dataset.tab)) {
        setTab(allowedTabs[0] || 'dashboard');
    }

    $('annonceCreateWrap').classList.toggle('hidden', state.user.role !== 'administration');
    $('btnAnnonceCreate').classList.toggle('hidden', state.user.role !== 'administration');
    $('acadAdminWrap').classList.toggle('hidden', state.user.role !== 'administration');
    $('insAdminWrap').classList.toggle('hidden', state.user.role !== 'administration');
    $('noteCreateWrap').classList.toggle('hidden', state.user.role !== 'professeur');
    $('btnNoteCreate').classList.toggle('hidden', state.user.role !== 'professeur');
    $('contenuProfWrap').classList.toggle('hidden', state.user.role !== 'professeur');
    $('presenceProfWrap').classList.toggle('hidden', state.user.role !== 'professeur');
}

export function renderUsers(users) {
    const { items, ui } = paginate(users, 'users');
    const rows = items.map((u) => `<tr>
        <td>${u.id}</td><td>${u.name}</td><td>${u.email}</td><td>${u.role}</td>
        <td>${u.classe_id || '-'} | L${u.niveau_licence || '-'}</td>
        <td>
            <button class="small-btn secondary" data-edit-user='${JSON.stringify({id:u.id,name:u.name,email:u.email,code:u.code_utilisateur,role:u.role,filiere_id:u.filiere_id||'',classe_id:u.classe_id||'',niveau_licence:u.niveau_licence||'',affectations:(u.affectations_professeur||[]).map((a)=>`${a.matiere_id}:${a.classe_id}`).join(",")}).replace(/'/g, '&apos;')}'>Editer</button>
            <button class="small-btn danger" data-del-user="${u.id}">Supprimer</button>
        </td>
    </tr>`);
    $('usersList').innerHTML = table(['ID', 'Nom', 'Email', 'Role', 'Classe/Niveau', 'Action'], rows) + ui;
}

export function renderAnnonces(list) {
    const canDelete = state.user && state.user.role === 'administration';
    const { items, ui } = paginate(list, 'annonces');
    const rows = items.map((a) => `<tr>
        <td>${a.id}</td><td>${a.titre}</td><td>${a.description || ''}</td>
        <td>${canDelete ? `
            <button class="small-btn secondary" data-edit-annonce='${JSON.stringify({id:a.id,titre:a.titre,description:a.description||''}).replace(/'/g, '&apos;')}'>Editer</button>
            <button class="small-btn danger" data-del-annonce="${a.id}">Supprimer</button>
        ` : '-'}</td>
    </tr>`);
    $('annoncesList').innerHTML = table(['ID', 'Titre', 'Description', 'Action'], rows) + ui;
}

export function renderNotes(list) {
    const canDelete = state.user && state.user.role === 'professeur';
    const { items, ui } = paginate(list, 'notes');
    const rows = items.map((n) => `<tr>
        <td>${n.id}</td><td>${n.type_evaluation}</td><td>#${n.matiere_id}</td><td>#${n.classe_id || '-'}</td><td>${n.note_obtenue}/${n.note_sur}</td>
        <td>${canDelete ? `
            <button class="small-btn secondary" data-edit-note='${JSON.stringify({id:n.id,type:n.type_evaluation,matiere:n.matiere_id,classe:n.classe_id,niveau:n.niveau_licence,filiere:n.filiere_id,score:n.note_obtenue,date:n.date_evaluation}).replace(/'/g, '&apos;')}'>Editer</button>
            <button class="small-btn danger" data-del-note="${n.id}">Supprimer</button>
        ` : '-'}</td>
    </tr>`);
    $('notesList').innerHTML = table(['ID', 'Type', 'Matiere', 'Classe', 'Score', 'Action'], rows) + ui;
}

export function openConfirm(text, fn) {
    $('confirmText').textContent = text;
    state.confirmAction = fn;
    $('confirmModal').style.display = 'flex';
}

export function closeConfirm() {
    state.confirmAction = null;
    $('confirmModal').style.display = 'none';
}
