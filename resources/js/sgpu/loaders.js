import { req } from './api';
import { state } from './state';
import { $ } from './dom';
import { getAllowedTabs, renderAnnonces, renderNotes, renderShell, renderUsers } from './render';

export async function loadDashboard() {
    const items = [];
    if (state.user.role === 'administration') items.push(`Utilisateurs: ${(await req('/utilisateurs')).length}`);
    else if (state.user.role === 'professeur') items.push(`Mes notes enregistrees: ${(await req('/notes')).length}`);
    else items.push(`Mes notes: ${(await req('/etudiant/notes')).length}`);
    $('dashboardData').innerHTML = items.map((i) => `<li>${i}</li>`).join('');
}

export async function loadUsers() {
    if (state.user.role !== 'administration') return $('usersList').innerHTML = '<p class="msg">Acces reserve a l administration.</p>';
    state.cacheUsers = await req('/utilisateurs');
    renderUsers(state.cacheUsers);
}

export async function loadAnnonces() {
    state.cacheAnnonces = state.user.role === 'etudiant' ? await req('/etudiant/annonces') : await req('/annonces');
    renderAnnonces(state.cacheAnnonces);
}

export async function loadFilieresMatieres() {
    if (state.user.role !== 'administration') {
        $('filieresList').innerHTML = '<li>Lecture reservee a l administration dans cette vue.</li>';
        $('matieresList').innerHTML = '<li>Lecture reservee a l administration dans cette vue.</li>';
        $('classesList').innerHTML = '<li>Lecture reservee a l administration dans cette vue.</li>';
        return;
    }
    const [filieres, matieres, classes] = await Promise.all([req('/filieres'), req('/matieres'), req('/classes')]);
    $('filieresList').innerHTML = filieres.map((f) => `<li>#${f.id} - ${f.nom} (L${f.niveau_licence})</li>`).join('') || '<li>Aucune filiere.</li>';
    $('matieresList').innerHTML = matieres.map((m) => `<li>#${m.id} - ${m.nom} (${m.code}) filiere #${m.filiere_id} classe #${m.classe_id || '-'}</li>`).join('') || '<li>Aucune matiere.</li>';
    $('classesList').innerHTML = classes.map((c) => `<li>#${c.id} - ${c.nom} (L${c.niveau_licence}) filiere #${c.filiere_id}</li>`).join('') || '<li>Aucune classe.</li>';
}

export async function loadInscriptions() {
    if (state.user.role !== 'administration') return $('insList').innerHTML = '<li>Module reserve a l administration.</li>';
    const matieres = await req('/matieres');
    $('insList').innerHTML = matieres.map((m) => `<li>Matiere #${m.id} - etudiants inscrits: ${(m.etudiants_inscrits || []).length}</li>`).join('') || '<li>Aucune donnee.</li>';
}

export async function loadNotes() {
    state.cacheNotes = state.user.role === 'etudiant' ? await req('/etudiant/notes') : await req('/notes');
    renderNotes(state.cacheNotes);
}

export async function loadContenus() {
    const list = state.user.role === 'etudiant' ? await req('/etudiant/contenus-cours') : (state.user.role === 'professeur' ? await req('/contenus-cours') : []);
    $('contenusList').innerHTML = list.map((c) => `<li>${c.titre} | type ${c.type_support} | matiere #${c.matiere_id}</li>`).join('') || '<li>Aucun contenu.</li>';
}

export async function loadPresences() {
    const list = state.user.role === 'etudiant' ? await req('/etudiant/presences') : (state.user.role === 'professeur' ? await req('/seances-presence') : []);
    $('presencesList').innerHTML = list.map((p) => state.user.role === 'etudiant'
        ? `<li>Seance #${p.seance_presence_id} | statut ${p.statut}</li>`
        : `<li>Seance #${p.id} | matiere #${p.matiere_id} | semaine ${p.semaine_code}</li>`).join('') || '<li>Aucune presence.</li>';
}

export async function loadEdt() {
    const list = state.user.role === 'etudiant' ? await req('/etudiant/emplois-du-temps') : await req('/emplois-du-temps');
    $('edtList').innerHTML = list.map((e) => `<li>${e.jour} ${e.heure_debut}-${e.heure_fin} | classe #${e.classe_id || '-'} | matiere #${e.matiere_id}</li>`).join('') || '<li>Aucun emploi du temps.</li>';
}

export async function refreshAll() {
    state.user = await req('/auth/me');
    renderShell();
    const allowed = getAllowedTabs(state.user.role);
    const jobs = [loadDashboard()];

    if (allowed.includes('users')) jobs.push(loadUsers());
    if (allowed.includes('annonces')) jobs.push(loadAnnonces());
    if (allowed.includes('academique')) jobs.push(loadFilieresMatieres());
    if (allowed.includes('inscriptions')) jobs.push(loadInscriptions());
    if (allowed.includes('notes')) jobs.push(loadNotes());
    if (allowed.includes('contenus')) jobs.push(loadContenus());
    if (allowed.includes('presences')) jobs.push(loadPresences());
    if (allowed.includes('edt')) jobs.push(loadEdt());

    await Promise.all(jobs);
}
