import { req } from './api';
import { $ } from './dom';
import { loadAnnonces, loadContenus, loadFilieresMatieres, loadInscriptions, loadNotes, loadPresences, loadUsers, refreshAll } from './loaders';
import { closeConfirm, openConfirm, renderAnnonces, renderNotes, renderUsers, setTab } from './render';
import { state } from './state';
import { msg, toast } from './utils';

export function bindEvents() {
    const applyTheme = (theme) => {
        const safeTheme = theme === 'dark' ? 'dark' : 'light';
        document.body.setAttribute('data-theme', safeTheme);
        localStorage.setItem('sgpu_theme', safeTheme);
        $('themeIcon').textContent = safeTheme === 'dark' ? '🌙' : '☀️';
        $('themeLabel').textContent = safeTheme === 'dark' ? 'Mode sombre' : 'Mode clair';
    };

    const requireFields = (pairs) => {
        for (const [id, label] of pairs) {
            if (!$(id).value.trim()) {
                throw new Error(`Champ requis: ${label}`);
            }
        }
    };

    const syncFiliereField = () => {
        const role = $('uRole').value;
        const isAdmin = role === 'administration';
        const isProf = role === 'professeur';
        const isEtu = role === 'etudiant';
        $('uFiliere').disabled = isAdmin;
        $('uNiveau').disabled = isAdmin;
        $('uClasse').disabled = isAdmin;
        $('uAffectations').disabled = !isProf;
        $('uFiliere').placeholder = isAdmin ? 'Non requis (admin)' : 'Filiere ID (requis)';
        $('uNiveau').placeholder = isAdmin ? 'Non requis (admin)' : 'Niveau licence (requis)';
        $('uClasse').placeholder = isAdmin ? 'Non requis (admin)' : 'Classe ID (requis)';
        $('uAffectations').placeholder = isProf
            ? 'Affectations requises (matiere:classe, ex 2:5,3:6)'
            : 'Reserve aux professeurs';
        if (isAdmin) {
            $('uFiliere').value = '';
            $('uNiveau').value = '';
            $('uClasse').value = '';
        }
        if (!isProf) $('uAffectations').value = '';
        if (isEtu) $('uPass').placeholder = 'Mot de passe (requis)';
    };

    const resetUserForm = () => {
        ['uName', 'uEmail', 'uCode', 'uFiliere', 'uNiveau', 'uClasse', 'uPass', 'uAffectations'].forEach((id) => {
            $(id).value = '';
        });
        $('uRole').value = 'etudiant';
        delete $('btnUserCreate').dataset.editId;
        $('btnUserCreate').textContent = 'Creer';
        $('btnUserCancelEdit').style.display = 'none';
        syncFiliereField();
    };

    const resetAnnonceForm = () => {
        ['anTitre', 'anDesc', 'anDate'].forEach((id) => { $(id).value = ''; });
        delete $('btnAnnonceCreate').dataset.editId;
        $('btnAnnonceCreate').textContent = 'Publier annonce';
        $('btnAnnonceCancelEdit').classList.add('hidden');
    };

    const resetNoteForm = () => {
        ['nCodeEtu', 'nMat', 'nClasse', 'nNiveau', 'nFiliere', 'nScore', 'nDate'].forEach((id) => {
            $(id).value = '';
        });
        $('nType').value = 'devoir';
        delete $('btnNoteCreate').dataset.editId;
        $('btnNoteCreate').textContent = 'Ajouter note';
        $('btnNoteCancelEdit').classList.add('hidden');
    };

    const resetFiliereForm = () => {
        ['fNom', 'fNiveau'].forEach((id) => { $(id).value = ''; });
        $('fSpec').value = 'false';
    };

    const resetClasseForm = () => {
        ['clNom', 'clNiveau', 'clFiliere'].forEach((id) => { $(id).value = ''; });
    };

    const resetMatiereForm = () => {
        ['mNom', 'mCode', 'mNiveau', 'mFiliere', 'mClasse', 'mProfIds'].forEach((id) => { $(id).value = ''; });
    };

    const resetInscriptionsForm = () => {
        ['iMatiere', 'iEtudiants'].forEach((id) => { $(id).value = ''; });
    };

    const resetContenuForm = () => {
        ['cMatiere', 'cTitre', 'cFichier', 'cUrl'].forEach((id) => { $(id).value = ''; });
        $('cType').value = 'pdf';
    };

    const resetPresenceForm = () => {
        ['pMatiere', 'pDateSeance', 'pSemaine', 'pEtuIds'].forEach((id) => { $(id).value = ''; });
        $('pStatut').value = 'present';
    };

    syncFiliereField();
    $('btnUserCancelEdit').style.display = 'none';
    applyTheme(localStorage.getItem('sgpu_theme') || 'light');
    $('btnThemeToggle').addEventListener('click', () => {
        const nextTheme = (localStorage.getItem('sgpu_theme') || 'light') === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme);
    });
    $('uRole').addEventListener('change', syncFiliereField);

    $('btnLogin').addEventListener('click', async () => {
        try {
            const data = await req('/auth/login', { method: 'POST', body: JSON.stringify({
                email: $('loginEmail').value.trim(),
                code_utilisateur: $('loginCode').value.trim(),
                device_name: $('loginDevice').value.trim() || 'web-v7',
            }) });
            state.token = data.token;
            localStorage.setItem('sgpu_token', state.token);
            state.user = data.user;
            msg('authMsg', 'Connexion reussie.', true);
            await refreshAll();
        } catch (e) { msg('authMsg', e.message); }
    });

    $('btnLogout').addEventListener('click', async () => {
        try { await req('/auth/logout', { method: 'POST' }); } catch (_) {}
        state.token = '';
        state.user = null;
        localStorage.removeItem('sgpu_token');
        location.reload();
    });
    $('btnRefresh').addEventListener('click', () => refreshAll().catch((e) => alert(e.message)));

    $('btnUserCreate').addEventListener('click', async () => {
        try {
            requireFields([
                ['uName', 'Nom'],
                ['uEmail', 'Email'],
                ['uCode', 'Code utilisateur'],
            ]);
            const payload = {
                name: $('uName').value.trim(),
                email: $('uEmail').value.trim(),
                code_utilisateur: $('uCode').value.trim(),
                role: $('uRole').value,
                password: $('uPass').value,
                filiere_id: $('uFiliere').value ? Number($('uFiliere').value) : null,
                niveau_licence: $('uNiveau').value ? Number($('uNiveau').value) : null,
                classe_id: $('uClasse').value ? Number($('uClasse').value) : null,
            };
            if (payload.role === 'professeur') {
                requireFields([
                    ['uFiliere', 'Filiere ID'],
                    ['uNiveau', 'Niveau licence'],
                    ['uClasse', 'Classe ID'],
                    ['uAffectations', 'Affectations professeur'],
                ]);
                payload.affectations = $('uAffectations').value
                    .split(',')
                    .map((v) => v.trim())
                    .filter(Boolean)
                    .map((pair) => {
                        const [matiereId, classeId] = pair.split(':').map((x) => Number(x.trim()));
                        return { matiere_id: matiereId, classe_id: classeId };
                    });
            } else {
                delete payload.affectations;
                if (payload.role === 'etudiant') {
                    requireFields([
                        ['uFiliere', 'Filiere ID'],
                        ['uNiveau', 'Niveau licence'],
                        ['uClasse', 'Classe ID'],
                    ]);
                }
            }

            const editId = $('btnUserCreate').dataset.editId;
            if (editId) {
                if (!payload.password) delete payload.password;
                await req(`/utilisateurs/${editId}`, { method: 'PUT', body: JSON.stringify(payload) });
                msg('uMsg', 'Utilisateur modifie.', true);
            } else {
                await req('/utilisateurs', { method: 'POST', body: JSON.stringify(payload) });
                msg('uMsg', 'Utilisateur cree.', true);
            }
            resetUserForm();
            await loadUsers();
        } catch (e) { msg('uMsg', e.message); }
    });
    $('uSearch').addEventListener('input', () => renderUsers(state.cacheUsers.filter((u) => `${u.name} ${u.email}`.toLowerCase().includes($('uSearch').value.toLowerCase().trim()))));

    $('btnAnnonceCreate').addEventListener('click', async () => {
        try {
            const payload = { titre: $('anTitre').value.trim(), description: $('anDesc').value.trim(), publie_le: $('anDate').value ? `${$('anDate').value.replace('T', ' ')}:00` : new Date().toISOString().slice(0, 19).replace('T', ' '), publie_par: state.user.id };
            const editId = $('btnAnnonceCreate').dataset.editId;
            if (editId) {
                await req(`/annonces/${editId}`, { method: 'PUT', body: JSON.stringify(payload) });
                msg('anMsg', 'Annonce modifiee.', true);
            } else {
                await req('/annonces', { method: 'POST', body: JSON.stringify(payload) });
                msg('anMsg', 'Annonce publiee.', true);
            }
            resetAnnonceForm();
            await loadAnnonces();
        } catch (e) { msg('anMsg', e.message); }
    });
    $('anSearch').addEventListener('input', () => renderAnnonces(state.cacheAnnonces.filter((a) => `${a.titre || ''} ${a.description || ''}`.toLowerCase().includes($('anSearch').value.toLowerCase().trim()))));

    $('btnFiliereCreate').addEventListener('click', async () => {
        try { await req('/filieres', { method: 'POST', body: JSON.stringify({ nom: $('fNom').value.trim(), niveau_licence: Number($('fNiveau').value), est_specialisation: $('fSpec').value === 'true' }) }); msg('acadMsg', 'Filiere ajoutee.', true); resetFiliereForm(); await loadFilieresMatieres(); }
        catch (e) { msg('acadMsg', e.message); }
    });
    $('btnClasseCreate').addEventListener('click', async () => {
        try {
            await req('/classes', { method: 'POST', body: JSON.stringify({ nom: $('clNom').value.trim(), niveau_licence: Number($('clNiveau').value), filiere_id: Number($('clFiliere').value) }) });
            msg('acadMsg', 'Classe ajoutee.', true);
            resetClasseForm();
            await loadFilieresMatieres();
        } catch (e) { msg('acadMsg', e.message); }
    });
    $('btnMatiereCreate').addEventListener('click', async () => {
        try {
            const profs = $('mProfIds').value.trim() ? $('mProfIds').value.split(',').map((v) => Number(v.trim())).filter(Boolean) : [];
            await req('/matieres', { method: 'POST', body: JSON.stringify({ nom: $('mNom').value.trim(), code: $('mCode').value.trim(), niveau_licence: Number($('mNiveau').value), filiere_id: Number($('mFiliere').value), classe_id: $('mClasse').value ? Number($('mClasse').value) : null, professeur_ids: profs }) });
            msg('acadMsg', 'Matiere ajoutee.', true);
            resetMatiereForm();
            await loadFilieresMatieres();
        } catch (e) { msg('acadMsg', e.message); }
    });
    $('btnInscriptionsSync').addEventListener('click', async () => {
        try { await req(`/matieres/${Number($('iMatiere').value)}/inscriptions`, { method: 'PUT', body: JSON.stringify({ etudiant_ids: $('iEtudiants').value.split(',').map((v) => Number(v.trim())).filter(Boolean) }) }); msg('insMsg', 'Inscriptions synchronisees.', true); resetInscriptionsForm(); await loadInscriptions(); }
        catch (e) { msg('insMsg', e.message); }
    });

    $('btnNoteCreate').addEventListener('click', async () => {
        try {
            requireFields([
                ['nCodeEtu', 'Code etudiant'],
                ['nMat', 'Matiere ID'],
                ['nClasse', 'Classe ID'],
                ['nNiveau', 'Niveau'],
                ['nFiliere', 'Filiere ID'],
                ['nScore', 'Note'],
                ['nDate', 'Date evaluation'],
            ]);
            const payload = {
                code_etudiant: $('nCodeEtu').value.trim(),
                matiere_id: Number($('nMat').value),
                classe_id: Number($('nClasse').value),
                niveau_licence: Number($('nNiveau').value),
                filiere_id: Number($('nFiliere').value),
                type_evaluation: $('nType').value,
                note_obtenue: Number($('nScore').value),
                note_sur: 20,
                date_evaluation: $('nDate').value,
            };
            const editId = $('btnNoteCreate').dataset.editId;
            if (editId) {
                await req(`/notes/${editId}`, { method: 'PUT', body: JSON.stringify(payload) });
                msg('nMsg', 'Note modifiee.', true);
            } else {
                await req('/notes', { method: 'POST', body: JSON.stringify(payload) });
                msg('nMsg', 'Note ajoutee.', true);
            }
            resetNoteForm();
            await loadNotes();
        } catch (e) { msg('nMsg', e.message); }
    });
    $('nSearch').addEventListener('input', () => renderNotes(state.cacheNotes.filter((n) => `${n.type_evaluation} ${n.matiere_id}`.toLowerCase().includes($('nSearch').value.toLowerCase().trim()))));

    $('btnContenuCreate').addEventListener('click', async () => {
        try { await req('/contenus-cours', { method: 'POST', body: JSON.stringify({ matiere_id: Number($('cMatiere').value), titre: $('cTitre').value.trim(), type_support: $('cType').value, chemin_fichier: $('cFichier').value.trim() || null, url_video: $('cUrl').value.trim() || null }) }); msg('cMsg', 'Contenu ajoute.', true); resetContenuForm(); await loadContenus(); }
        catch (e) { msg('cMsg', e.message); }
    });
    $('btnSeanceCreate').addEventListener('click', async () => {
        try { await req('/seances-presence', { method: 'POST', body: JSON.stringify({ matiere_id: Number($('pMatiere').value), date_seance: $('pDateSeance').value, semaine_code: $('pSemaine').value.trim(), presences: $('pEtuIds').value.split(',').map((v) => Number(v.trim())).filter(Boolean).map((id) => ({ etudiant_id: id, statut: $('pStatut').value })) }) }); msg('pMsg', 'Seance creee.', true); resetPresenceForm(); await loadPresences(); }
        catch (e) { msg('pMsg', e.message); }
    });

    document.addEventListener('click', async (e) => {
        const { delUser: userId, delAnnonce: annonceId, delNote: noteId, editUser, editAnnonce, editNote, page: pageKey, dir: pageDir } = e.target.dataset;
        try {
            if (userId) openConfirm('Supprimer cet utilisateur ?', async () => { await req(`/utilisateurs/${userId}`, { method: 'DELETE' }); toast('Utilisateur supprime.', true); await loadUsers(); closeConfirm(); });
            if (annonceId) openConfirm('Supprimer cette annonce ?', async () => { await req(`/annonces/${annonceId}`, { method: 'DELETE' }); toast('Annonce supprimee.', true); await loadAnnonces(); closeConfirm(); });
            if (noteId) openConfirm('Supprimer cette note ?', async () => { await req(`/notes/${noteId}`, { method: 'DELETE' }); toast('Note supprimee.', true); await loadNotes(); closeConfirm(); });
            if (editUser) {
                const v = JSON.parse(editUser.replace(/&apos;/g, '\''));
                $('uName').value = v.name || ''; $('uEmail').value = v.email || ''; $('uCode').value = v.code || ''; $('uRole').value = v.role || 'etudiant'; $('uFiliere').value = v.filiere_id || ''; $('uNiveau').value = v.niveau_licence || ''; $('uClasse').value = v.classe_id || ''; $('uAffectations').value = v.affectations || ''; $('uPass').value = '';
                syncFiliereField();
                $('btnUserCancelEdit').style.display = '';
                $('btnUserCreate').dataset.editId = v.id; $('btnUserCreate').textContent = 'Mettre a jour'; msg('uMsg', `Edition utilisateur #${v.id}`, true);
            }
            if (editAnnonce) {
                const v = JSON.parse(editAnnonce.replace(/&apos;/g, '\''));
                $('anTitre').value = v.titre || ''; $('anDesc').value = v.description || '';
                $('btnAnnonceCancelEdit').classList.remove('hidden');
                $('btnAnnonceCreate').dataset.editId = v.id; $('btnAnnonceCreate').textContent = 'Mettre a jour annonce'; msg('anMsg', `Edition annonce #${v.id}`, true);
            }
            if (editNote) {
                const v = JSON.parse(editNote.replace(/&apos;/g, '\''));
                $('nCodeEtu').value = ''; $('nMat').value = v.matiere || ''; $('nClasse').value = v.classe || ''; $('nNiveau').value = v.niveau || ''; $('nFiliere').value = v.filiere || ''; $('nType').value = v.type || 'devoir'; $('nScore').value = v.score || ''; $('nDate').value = (v.date || '').slice(0, 10);
                $('btnNoteCancelEdit').classList.remove('hidden');
                $('btnNoteCreate').dataset.editId = v.id; $('btnNoteCreate').textContent = 'Mettre a jour note'; msg('nMsg', `Edition note #${v.id}`, true);
            }
            if (pageKey && pageDir) {
                state.pager[pageKey] = Math.max(1, state.pager[pageKey] + Number(pageDir));
                if (pageKey === 'users') renderUsers(state.cacheUsers);
                if (pageKey === 'annonces') renderAnnonces(state.cacheAnnonces);
                if (pageKey === 'notes') renderNotes(state.cacheNotes);
            }
        } catch (err) { toast(err.message, false); }
    });

    $('btnConfirmNo').addEventListener('click', closeConfirm);
    $('btnUserCancelEdit').addEventListener('click', () => { resetUserForm(); msg('uMsg', 'Edition utilisateur annulee.', true); });
    $('btnAnnonceCancelEdit').addEventListener('click', () => { resetAnnonceForm(); msg('anMsg', 'Edition annonce annulee.', true); });
    $('btnNoteCancelEdit').addEventListener('click', () => { resetNoteForm(); msg('nMsg', 'Edition note annulee.', true); });
    $('btnFiliereReset').addEventListener('click', () => { resetFiliereForm(); msg('acadMsg', 'Saisie filiere annulee.', true); });
    $('btnClasseReset').addEventListener('click', () => { resetClasseForm(); msg('acadMsg', 'Saisie classe annulee.', true); });
    $('btnMatiereReset').addEventListener('click', () => { resetMatiereForm(); msg('acadMsg', 'Saisie matiere annulee.', true); });
    $('btnInscriptionsReset').addEventListener('click', () => { resetInscriptionsForm(); msg('insMsg', 'Saisie inscriptions annulee.', true); });
    $('btnContenuReset').addEventListener('click', () => { resetContenuForm(); msg('cMsg', 'Saisie contenu annulee.', true); });
    $('btnPresenceReset').addEventListener('click', () => { resetPresenceForm(); msg('pMsg', 'Saisie presence annulee.', true); });
    $('btnConfirmYes').addEventListener('click', async () => {
        if (!state.confirmAction) return closeConfirm();
        try { await state.confirmAction(); } catch (e) { toast(e.message, false); closeConfirm(); }
    });

    document.querySelectorAll('.sidebar button[data-tab]').forEach((btn) => btn.addEventListener('click', () => setTab(btn.dataset.tab)));
}
