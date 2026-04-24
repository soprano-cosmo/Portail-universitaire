<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SGPU - Interface V7</title>
    @vite('resources/js/sgpu.js')
</head>
<body>
<div id="authWrap" class="content">
    <div class="card" style="max-width: 760px; margin: 40px auto;">
        <h1>Connexion SGPU</h1>
        <div class="row">
            <div class="col"><input id="loginEmail" type="email" placeholder="Email"></div>
            <div class="col"><input id="loginCode" type="text" placeholder="Code utilisateur"></div>
            <div class="col"><input id="loginDevice" type="text" placeholder="Appareil (optionnel)"></div>
        </div>
        <button id="btnLogin">Se connecter</button>
        <p id="authMsg" class="msg"></p>
    </div>
</div>

<div id="appWrap" class="layout hidden">
    <aside class="sidebar">
        <h2>SGPU</h2>
        <button data-tab="dashboard" class="active">Tableau de bord</button>
        <button data-tab="users">Utilisateurs</button>
        <button data-tab="annonces">Annonces</button>
        <button data-tab="academique">Filieres & Matieres</button>
        <button data-tab="inscriptions">Inscriptions</button>
        <button data-tab="notes">Notes</button>
        <button data-tab="contenus">Contenus</button>
        <button data-tab="presences">Presences</button>
        <button data-tab="edt">Emplois du temps</button>
    </aside>
    <main class="content">
        <div class="card top">
            <div>
                <h3 id="welcome"></h3>
                <span id="role" class="badge"></span>
            </div>
            <div class="row" style="min-width: 260px;">
                <div class="col">
                    <button id="btnThemeToggle" class="secondary theme-toggle" title="Basculer clair/sombre">
                        <span id="themeIcon">☀️</span>
                        <span id="themeLabel">Mode clair</span>
                    </button>
                </div>
                <div class="col"><button id="btnRefresh" class="secondary">Rafraichir</button></div>
                <div class="col"><button id="btnLogout" class="danger">Deconnexion</button></div>
            </div>
        </div>

        <section id="tab-dashboard" class="card">
            <h3>Vue generale</h3>
            <ul id="dashboardData" class="list"></ul>
        </section>

        <section id="tab-users" class="card hidden">
            <div class="toolbar">
                <h3 style="margin:0;">Utilisateurs (admin)</h3>
                <input id="uSearch" placeholder="Rechercher nom/email" style="max-width:280px;">
            </div>
            <p class="msg">Astuce: etudiant/professeur exigent filiere, niveau et classe. Un professeur exige aussi des affectations (matiere:classe).</p>
            <div class="row">
                <div class="col"><input id="uName" placeholder="Nom"></div>
                <div class="col"><input id="uEmail" placeholder="Email"></div>
                <div class="col"><input id="uCode" placeholder="Code utilisateur"></div>
            </div>
            <div class="row">
                <div class="col">
                    <select id="uRole">
                        <option value="etudiant">etudiant</option>
                        <option value="professeur">professeur</option>
                        <option value="administration">administration</option>
                    </select>
                </div>
                <div class="col"><input id="uFiliere" type="number" placeholder="Filiere ID"></div>
                <div class="col"><input id="uNiveau" type="number" min="1" max="3" placeholder="Niveau licence"></div>
                <div class="col"><input id="uClasse" type="number" placeholder="Classe ID"></div>
                <div class="col"><input id="uPass" type="password" placeholder="Mot de passe"></div>
            </div>
            <div class="row">
                <div class="col"><input id="uAffectations" placeholder="Affectations prof (matiere:classe, ex 2:5,3:6)"></div>
            </div>
            <div class="row">
                <div class="col"><button id="btnUserCreate">Creer</button></div>
                <div class="col"><button id="btnUserCancelEdit" class="secondary">Annuler edition</button></div>
            </div>
            <p id="uMsg" class="msg"></p>
            <div id="usersList" class="table-wrap"></div>
        </section>

        <section id="tab-annonces" class="card hidden">
            <div class="toolbar">
                <h3 style="margin:0;">Annonces</h3>
                <input id="anSearch" placeholder="Rechercher titre" style="max-width:280px;">
            </div>
            <div id="annonceCreateWrap" class="row hidden">
                <div class="col"><input id="anTitre" placeholder="Titre"></div>
                <div class="col"><input id="anDesc" placeholder="Description"></div>
                <div class="col"><input id="anDate" type="datetime-local"></div>
            </div>
            <div class="row">
                <div class="col"><button id="btnAnnonceCreate" class="hidden">Publier annonce</button></div>
                <div class="col"><button id="btnAnnonceCancelEdit" class="secondary hidden">Annuler edition</button></div>
            </div>
            <p id="anMsg" class="msg"></p>
            <div id="annoncesList" class="table-wrap"></div>
        </section>

        <section id="tab-academique" class="card hidden">
            <h3>Filieres & Matieres</h3>
            <div id="acadAdminWrap" class="hidden">
                <p class="block-title">Ajouter une filiere</p>
                <div class="row">
                    <div class="col"><input id="fNom" placeholder="Nom filiere"></div>
                    <div class="col"><input id="fNiveau" type="number" min="1" max="3" placeholder="Niveau licence"></div>
                    <div class="col">
                        <select id="fSpec">
                            <option value="false">Non specialisation</option>
                            <option value="true">Specialisation</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col"><button id="btnFiliereCreate">Ajouter filiere</button></div>
                    <div class="col"><button id="btnFiliereReset" class="secondary">Annuler saisie</button></div>
                </div>
                <p class="block-title">Ajouter une classe</p>
                <div class="row">
                    <div class="col"><input id="clNom" placeholder="Nom classe (ex: L2-A)"></div>
                    <div class="col"><input id="clNiveau" type="number" min="1" max="3" placeholder="Niveau licence"></div>
                    <div class="col"><input id="clFiliere" type="number" placeholder="Filiere ID"></div>
                </div>
                <div class="row">
                    <div class="col"><button id="btnClasseCreate">Ajouter classe</button></div>
                    <div class="col"><button id="btnClasseReset" class="secondary">Annuler saisie</button></div>
                </div>
                <p class="block-title">Ajouter une matiere</p>
                <div class="row">
                    <div class="col"><input id="mNom" placeholder="Nom matiere"></div>
                    <div class="col"><input id="mCode" placeholder="Code matiere"></div>
                    <div class="col"><input id="mNiveau" type="number" min="1" max="3" placeholder="Niveau licence"></div>
                </div>
                <div class="row">
                <div class="col"><input id="mFiliere" type="number" placeholder="Filiere ID"></div>
                <div class="col"><input id="mClasse" type="number" placeholder="Classe ID (optionnel)"></div>
                    <div class="col"><input id="mProfIds" placeholder="Prof IDs (ex: 2,5)"></div>
                </div>
                <div class="row">
                    <div class="col"><button id="btnMatiereCreate">Ajouter matiere</button></div>
                    <div class="col"><button id="btnMatiereReset" class="secondary">Annuler saisie</button></div>
                </div>
                <p id="acadMsg" class="msg"></p>
            </div>
            <p class="block-title">Liste des filieres</p>
            <ul id="filieresList" class="list"></ul>
            <p class="block-title">Liste des matieres</p>
            <ul id="matieresList" class="list"></ul>
            <p class="block-title">Liste des classes</p>
            <ul id="classesList" class="list"></ul>
        </section>

        <section id="tab-inscriptions" class="card hidden">
            <h3>Inscriptions (admin)</h3>
            <div id="insAdminWrap" class="hidden">
                <div class="row">
                    <div class="col"><input id="iMatiere" type="number" placeholder="Matiere ID"></div>
                    <div class="col"><input id="iEtudiants" placeholder="Etudiants IDs (ex: 3,4,5)"></div>
                </div>
                <div class="row">
                    <div class="col"><button id="btnInscriptionsSync">Synchroniser inscriptions</button></div>
                    <div class="col"><button id="btnInscriptionsReset" class="secondary">Annuler saisie</button></div>
                </div>
            </div>
            <p id="insMsg" class="msg"></p>
            <ul id="insList" class="list"></ul>
        </section>

        <section id="tab-notes" class="card hidden">
            <div class="toolbar">
                <h3 style="margin:0;">Notes</h3>
                <input id="nSearch" placeholder="Filtrer par matiere/type" style="max-width:280px;">
            </div>
            <p class="msg">Saisie professeur: renseigner code etudiant, matiere, classe, niveau, filiere puis type d evaluation.</p>
            <div id="noteCreateWrap" class="row hidden">
                <div class="col"><input id="nCodeEtu" placeholder="Code etudiant"></div>
                <div class="col"><input id="nMat" type="number" placeholder="Matiere ID"></div>
                <div class="col"><input id="nClasse" type="number" placeholder="Classe ID"></div>
                <div class="col"><input id="nNiveau" type="number" min="1" max="3" placeholder="Niveau"></div>
                <div class="col"><input id="nFiliere" type="number" placeholder="Filiere ID"></div>
                <div class="col"><select id="nType"><option>devoir</option><option>interrogation</option><option>semestre</option></select></div>
                <div class="col"><input id="nScore" type="number" placeholder="Note"></div>
                <div class="col"><input id="nDate" type="date"></div>
            </div>
            <div class="row">
                <div class="col"><button id="btnNoteCreate" class="hidden">Ajouter note</button></div>
                <div class="col"><button id="btnNoteCancelEdit" class="secondary hidden">Annuler edition</button></div>
            </div>
            <p id="nMsg" class="msg"></p>
            <div id="notesList" class="table-wrap"></div>
        </section>

        <section id="tab-contenus" class="card hidden">
            <h3>Contenus de cours</h3>
            <div id="contenuProfWrap" class="hidden">
                <div class="row">
                    <div class="col"><input id="cMatiere" type="number" placeholder="Matiere ID"></div>
                    <div class="col"><input id="cTitre" placeholder="Titre"></div>
                    <div class="col">
                        <select id="cType">
                            <option value="pdf">pdf</option>
                            <option value="word">word</option>
                            <option value="video">video</option>
                            <option value="autre">autre</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col"><input id="cFichier" placeholder="Chemin fichier (optionnel)"></div>
                    <div class="col"><input id="cUrl" placeholder="URL video (optionnel)"></div>
                </div>
                <div class="row">
                    <div class="col"><button id="btnContenuCreate">Ajouter contenu</button></div>
                    <div class="col"><button id="btnContenuReset" class="secondary">Annuler saisie</button></div>
                </div>
            </div>
            <p id="cMsg" class="msg"></p>
            <ul id="contenusList" class="list"></ul>
        </section>

        <section id="tab-presences" class="card hidden">
            <h3>Presences</h3>
            <div id="presenceProfWrap" class="hidden">
                <div class="row">
                    <div class="col"><input id="pMatiere" type="number" placeholder="Matiere ID"></div>
                    <div class="col"><input id="pDateSeance" type="date"></div>
                    <div class="col"><input id="pSemaine" placeholder="Semaine code (ex: 2026-W17)"></div>
                </div>
                <div class="row">
                    <div class="col"><input id="pEtuIds" placeholder="Etudiant IDs (ex: 3,4)"></div>
                    <div class="col">
                        <select id="pStatut">
                            <option value="present">present</option>
                            <option value="absent">absent</option>
                            <option value="retard">retard</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col"><button id="btnSeanceCreate">Creer seance + presences</button></div>
                    <div class="col"><button id="btnPresenceReset" class="secondary">Annuler saisie</button></div>
                </div>
            </div>
            <p id="pMsg" class="msg"></p>
            <ul id="presencesList" class="list"></ul>
        </section>

        <section id="tab-edt" class="card hidden">
            <h3>Emplois du temps</h3>
            <ul id="edtList" class="list"></ul>
        </section>
    </main>
</div>
<div id="toast"></div>
<div id="confirmModal" class="modal-backdrop">
    <div class="modal">
        <h4>Confirmation</h4>
        <p id="confirmText">Confirmer cette action ?</p>
        <div class="row">
            <div class="col"><button id="btnConfirmNo" class="secondary">Annuler</button></div>
            <div class="col"><button id="btnConfirmYes" class="danger">Confirmer</button></div>
        </div>
    </div>
</div>

</body>
</html>
