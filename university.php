<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#f8f8f6" />
    <title>Espace universitaire — Reclamnot</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="nav-actions.css" />
    <link rel="stylesheet" href="university.css" />
    <link rel="stylesheet" href="university-people.css" />
    <link rel="stylesheet" href="university-claims.css" />
    <link rel="stylesheet" href="voice-assistant.css" />
    <script src="university.js" defer></script>
    <script src="voice-assistant.js?v=20261129-voice-v3" defer></script>
  </head>
  <body class="university-page">
    <div class="university-layout">
      <aside class="university-sidebar" aria-label="Navigation de l’espace universitaire">
        <a class="brand sidebar-brand" href="index.html" aria-label="Reclamnot, accueil"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>reclamnot<span class="brand-period">.</span></span></a>
        <div class="sidebar-profile">
          <div class="admin-avatar" id="admin-avatar">A</div>
          <div class="admin-profile-copy"><strong id="admin-name">…</strong><span>Administrateur</span><small id="sidebar-university">Chargement…</small></div>
        </div>
        <nav class="university-menu" aria-label="Fonctions de l’espace">
          <span class="menu-caption">ESPACE UNIVERSITAIRE</span>
          <button class="menu-item is-active" type="button" data-university-view="dashboard"><span class="menu-icon">⌂</span>Tableau de bord</button>
          <button class="menu-item" type="button" data-university-view="academic-years"><span class="menu-icon">◷</span>Années universitaires</button>
          <button class="menu-item" type="button" data-university-view="programs"><span class="menu-icon">▤</span>Filières et licences</button>
          <button class="menu-item" type="button" data-university-view="subjects"><span class="menu-icon">▧</span>Matières</button>
          <button class="menu-item" type="button" data-university-view="claims"><span class="menu-icon">✉</span>Réclamations <span class="menu-count" id="sidebar-claim-count">0</span></button>
          <button class="menu-item" type="button" data-university-view="students"><span class="menu-icon">♙</span>Étudiants</button>
          <button class="menu-item" type="button" data-university-view="staff"><span class="menu-icon">♧</span>Personnel</button>
        </nav>
        <div class="sidebar-bottom"><span class="sidebar-status"><i></i> Espace actif</span><button id="logout-button" class="sidebar-logout" type="button"><span>↗</span> Déconnexion</button></div>
      </aside>
      <div class="university-workspace">
        <header class="workspace-topbar"><span>Administration de l’établissement</span><span class="university-kind" id="university-kind"></span></header>
        <main class="university-main">
          <div class="university-alert" id="university-alert" role="status" aria-live="polite" hidden></div>
          <section class="university-view" data-view-panel="dashboard">
            <div class="page-heading"><div><div class="eyebrow"><span class="eyebrow-star" aria-hidden="true">✳</span> ESPACE DE GESTION</div><h1>Bonjour, <span id="admin-greeting">…</span></h1><p id="university-context">Chargement de votre espace universitaire…</p></div><span class="page-heading-mark">RN</span></div>
            <div class="university-stats" aria-label="Résumé de l’espace">
              <article class="university-stat"><span class="university-stat-icon">◷</span><div><strong id="stat-years">0</strong><span>Années universitaires</span></div></article>
              <article class="university-stat"><span class="university-stat-icon stat-green">▤</span><div><strong id="stat-programs">0</strong><span>Filières</span></div></article>
              <article class="university-stat"><span class="university-stat-icon stat-blue">◷</span><div><strong id="stat-pending-students">0</strong><span>Demandes étudiantes</span></div></article>
              <article class="university-stat"><span class="university-stat-icon stat-orange">♙</span><div><strong id="stat-students">0</strong><span>Étudiants actifs</span></div></article>
              <article class="university-stat"><span class="university-stat-icon stat-green">♧</span><div><strong id="stat-staff">0</strong><span>Personnel actif</span></div></article>
              <article class="university-stat"><span class="university-stat-icon stat-orange">✉</span><div><strong id="stat-claims">0</strong><span>Réclamations à traiter</span></div></article>
            </div>
            <section class="setup-card"><div class="setup-heading"><div><span class="form-kicker">DÉMARRAGE</span><h2>Configurez votre espace</h2><p>Suivez ces étapes pour ouvrir les inscriptions aux étudiants.</p></div><span class="setup-progress" id="setup-progress">0/3</span></div>
              <div class="setup-steps">
                <button class="setup-step" type="button" data-open-view="academic-years"><span class="setup-step-number">01</span><span><strong>Ajouter une année universitaire</strong><small>Saisissez son libellé.</small></span><span class="setup-arrow">→</span></button>
                <button class="setup-step" type="button" data-open-view="programs"><span class="setup-step-number">02</span><span><strong>Créer vos filières</strong><small>Choisissez une licence de 3, 5 ou 7 ans.</small></span><span class="setup-arrow">→</span></button>
                <button class="setup-step" type="button" data-open-view="subjects"><span class="setup-step-number">03</span><span><strong>Renseigner les matières</strong><small>Associez-les à chaque année de licence.</small></span><span class="setup-arrow">→</span></button>
              </div>
            </section>
            <p class="university-footnote">Les étudiants pourront s’inscrire lorsque votre université, votre année et au moins une filière seront configurées.</p>
          </section>

          <section class="university-view" data-view-panel="academic-years" hidden>
            <div class="page-heading"><div><div class="eyebrow">CONFIGURATION</div><h1>Années <span>universitaires</span></h1><p>Définissez les périodes de formation de votre établissement.</p></div></div>
            <div class="management-grid">
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">NOUVELLE ANNÉE</span><h2>Ajouter une année</h2><p>Saisissez son libellé. Les niveaux des filières existantes seront générés automatiquement.</p></div>
                <form class="university-form" id="year-form" data-action="academic_year">
                  <label for="year-label">Libellé</label><input id="year-label" name="label" required maxlength="30" placeholder="Ex. 2026-2027" />
                  <button class="button button-primary" type="submit">Ajouter l’année <span aria-hidden="true">→</span></button>
                </form>
              </section>
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">VOTRE CALENDRIER</span><h2>Années enregistrées</h2><p>Les périodes configurées pour l’établissement.</p></div><div class="year-list" id="year-list"><div class="catalog-empty">Chargement…</div></div></section>
            </div>
          </section>

          <section class="university-view" data-view-panel="programs" hidden>
            <div class="page-heading"><div><div class="eyebrow">STRUCTURE DES FORMATIONS</div><h1>Filières et <span>licences</span></h1><p>Choisissez la durée de chaque licence. Reclamnot crée ses années automatiquement.</p></div></div>
            <div class="management-grid">
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">NOUVELLE FILIÈRE</span><h2>Créer une filière</h2><p>Les niveaux de la licence seront disponibles pour la saisie des matières.</p></div>
                <form class="university-form" id="program-form" data-action="program_year">
                  <label for="program-name">Nom de la filière</label><input id="program-name" name="name" required maxlength="180" placeholder="Ex. Informatique" />
                  <label for="program-code">Code de la filière</label><input id="program-code" name="code" required maxlength="40" placeholder="Ex. INFO" pattern="[A-Za-z0-9_-]{2,40}" />
                  <label for="program-duration">Nombre d’années de licence</label><select id="program-duration" name="duration_years" required><option value="">Choisissez la durée</option><option value="3">Licence en 3 ans</option><option value="5">Licence en 5 ans</option><option value="7">Licence en 7 ans</option></select>
                  <label for="program-academic-year">Année universitaire de départ</label><select id="program-academic-year" name="academic_year_id" required><option value="">Ajoutez d’abord une année universitaire</option></select>
                  <button class="button button-primary" id="program-submit" type="submit" disabled>Créer la filière <span aria-hidden="true">→</span></button>
                </form>
              </section>
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">VOS FORMATIONS</span><h2>Filières enregistrées</h2><p>Durée choisie et niveaux créés pour chaque période.</p></div><div class="program-list" id="program-list"><div class="catalog-empty">Chargement…</div></div></section>
            </div>
          </section>

          <section class="university-view" data-view-panel="subjects" hidden>
            <div class="page-heading"><div><div class="eyebrow">PROGRAMME DES ENSEIGNEMENTS</div><h1>Les <span>matières</span></h1><p>Choisissez une filière et une année de licence pour ajouter ses matières.</p></div></div>
            <div class="management-grid">
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">NOUVEL ENSEIGNEMENT</span><h2>Ajouter une matière</h2><p>Une matière est rattachée à un niveau de licence et à un semestre.</p></div>
                <form class="university-form" id="subject-form" data-action="subject">
                  <label for="subject-program-year">Filière et année de licence</label><select id="subject-program-year" name="program_year_id" required><option value="">Créez d’abord une filière</option></select>
                  <label for="subject-name">Nom de la matière</label><input id="subject-name" name="name" required maxlength="180" placeholder="Ex. Algorithmique" />
                  <label for="subject-code">Code de la matière</label><input id="subject-code" name="code" required maxlength="40" placeholder="Ex. INFO101" pattern="[A-Za-z0-9_-]{2,40}" />
                  <label for="subject-semester">Semestre</label><select id="subject-semester" name="semester" required><option value="">Choisir un semestre</option><option value="1">Semestre 1</option><option value="2">Semestre 2</option><option value="3">Semestre 3</option><option value="4">Semestre 4</option></select>
                  <button class="button button-primary" id="subject-submit" type="submit" disabled>Ajouter la matière <span aria-hidden="true">→</span></button>
                </form>
              </section>
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">VOTRE PROGRAMME</span><h2>Matières par niveau</h2><p>Vérifiez le contenu associé à chaque année de licence.</p></div><div class="subject-list" id="subject-list"><div class="catalog-empty">Chargement…</div></div></section>
            </div>
          </section>

          <section class="university-view" data-view-panel="students" hidden>
            <div class="page-heading"><div><div class="eyebrow">ACCÈS AUX ÉTUDIANTS</div><h1>Demandes et <span>étudiants</span></h1><p>Vérifiez leur inscription et activez les comptes correspondant à votre établissement.</p></div></div>
            <div class="people-grid">
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">À TRAITER</span><h2>Demandes d’inscription</h2><p>Un étudiant pourra se connecter après votre activation.</p></div><div class="people-list" id="pending-students"><div class="catalog-empty">Chargement…</div></div></section>
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">COMPTES OUVERTS</span><h2>Étudiants actifs</h2><p>Comptes autorisés à accéder à leur espace étudiant.</p></div><div class="people-list" id="active-students"><div class="catalog-empty">Chargement…</div></div></section>
            </div>
          </section>

          <section class="university-view" data-view-panel="claims" hidden>
            <div class="page-heading"><div><div class="eyebrow">SUIVI DES DOSSIERS</div><h1>Réclamations <span>de notes</span></h1><p>Ouvrez une réclamation pour consulter son historique complet : affectation au professeur, retour interne et messages envoyés à l’étudiant.</p></div></div>
            <section class="management-card claims-management">
              <div class="claims-toolbar">
                <label>Rechercher<input id="claim-search" type="search" placeholder="Étudiant, matière ou numéro" /></label>
                <label>Statut<select id="claim-status-filter"><option value="all">Tous les statuts</option></select></label>
                <label>Filière<select id="claim-program-filter"><option value="all">Toutes les filières</option></select></label>
                <label>Année<select id="claim-year-filter"><option value="all">Toutes les années</option></select></label>
              </div>
              <p class="claims-count" id="claims-count" aria-live="polite">Chargement des réclamations…</p>
              <div class="claims-list" id="claims-list"><div class="catalog-empty">Chargement…</div></div>
            </section>
          </section>

          <section class="university-view" data-view-panel="staff" hidden>
            <div class="page-heading"><div><div class="eyebrow">ACCÈS DU PERSONNEL</div><h1>Gérer le <span>personnel</span></h1><p>Le secrétariat suit toutes les filières. Les professeurs accèdent aux matières qui leur sont attribuées.</p></div></div>
            <div class="management-grid staff-grid">
              <section class="management-card"><div class="university-section-heading"><span class="form-kicker">NOUVELLE INVITATION</span><h2>Inviter un membre</h2><p>Le code d’invitation est lié à l’adresse saisie et expire après 7 jours.</p></div>
                <form class="university-form" id="staff-invite-form">
                  <label for="invite-email">Adresse e-mail</label><input id="invite-email" name="email" type="email" required maxlength="254" placeholder="nom@universite.edu" />
                  <label for="invite-role">Rôle dans l’université</label><select id="invite-role" name="role" required><option value="">Choisir un rôle</option><option value="institution_admin">Administrateur</option><option value="secretariat">Secrétariat</option><option value="teacher">Professeur</option></select>
                  <div id="invite-course-field" hidden><label for="invite-course">Matières attribuées</label><select id="invite-course" name="program_curriculum_ids" multiple size="7"><option value="">Choisir une ou plusieurs matières</option></select><small>Maintenez Ctrl (Windows) ou ⌘ (Mac) pour sélectionner plusieurs matières.</small></div>
                  <button class="button button-primary" type="submit">Créer l’invitation <span aria-hidden="true">→</span></button>
                </form>
                <p class="form-note">Après chaque code, vous pouvez saisir une autre adresse et continuer sans recharger la page.</p>
                <div class="invitation-result" id="invitation-result" hidden><strong>Code à transmettre</strong><p id="invitation-message"></p><div class="invitation-code-row"><code id="invitation-code"></code><button type="button" id="copy-invitation-code">Copier</button></div><small>Ce code ne sera plus affiché après avoir quitté cette page.</small></div>
              </section>
              <div class="staff-lists">
                <section class="management-card"><div class="university-section-heading"><span class="form-kicker">PÉRIMÈTRE PROFESSORAL</span><h2>Attribuer des matières</h2><p>Ajoutez une ou plusieurs filières et matières à un professeur déjà inscrit.</p></div><form class="university-form" id="teacher-assignment-form"><label for="assignment-teacher">Professeur</label><select id="assignment-teacher" required><option value="">Chargement…</option></select><label for="assignment-courses">Filières et matières</label><select id="assignment-courses" multiple size="7" required></select><small>Maintenez Ctrl (Windows) ou ⌘ (Mac) pour sélectionner plusieurs matières.</small><button class="button button-primary" type="submit">Enregistrer les attributions <span aria-hidden="true">→</span></button></form></section>
                <section class="management-card"><div class="university-section-heading"><span class="form-kicker">ACCÈS ACTIFS</span><h2>Personnel enregistré</h2><p>Rôles et périmètres attribués à chaque personne.</p></div><div class="people-list" id="staff-members"><div class="catalog-empty">Chargement…</div></div></section>
                <section class="management-card"><div class="university-section-heading"><span class="form-kicker">EN ATTENTE</span><h2>Invitations à accepter</h2><p>Annulez un code si vous ne souhaitez plus qu’il soit utilisé.</p></div><div class="people-list" id="staff-invitations"><div class="catalog-empty">Chargement…</div></div></section>
              </div>
            </div>
          </section>
        </main>
      </div>
    </div>
  </body>
</html>
