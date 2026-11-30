<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#f8f8f6" />
    <title>Espace du personnel — Reclamnot</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="university.css" />
    <link rel="stylesheet" href="university-claims.css" />
    <link rel="stylesheet" href="staff.css" />
    <link rel="stylesheet" href="voice-assistant.css" />
    <script src="staff.js" defer></script>
    <script src="voice-assistant.js?v=20261129-voice-v3" defer></script>
  </head>
  <body class="university-page">
    <div class="university-layout">
      <aside class="university-sidebar" aria-label="Navigation du personnel universitaire">
        <a class="brand sidebar-brand" href="index.html" aria-label="Reclamnot, accueil"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>reclamnot<span class="brand-period">.</span></span></a>
        <div class="sidebar-profile"><div class="admin-avatar" id="staff-avatar">P</div><div class="admin-profile-copy"><strong id="staff-name">…</strong><span id="staff-role">Personnel</span><small id="staff-institution">Chargement…</small></div></div>
        <nav class="university-menu" aria-label="Fonctions de l’espace">
          <span class="menu-caption">MON ESPACE</span>
          <a class="menu-item is-active" href="#mes-attributions"><span class="menu-icon">▤</span>Mes attributions</a>
          <a class="menu-item" href="#reclamations"><span class="menu-icon">✉</span>Réclamations <span class="menu-count" id="staff-claim-count">0</span></a>
        </nav>
        <div class="sidebar-bottom"><span class="sidebar-status"><i></i> Accès actif</span><button id="staff-logout" class="sidebar-logout" type="button"><span>↗</span> Déconnexion</button></div>
      </aside>
      <div class="university-workspace">
        <header class="workspace-topbar"><span>Espace du personnel universitaire</span><span class="university-kind" id="staff-role-chip">…</span></header>
        <main class="university-main staff-main">
          <div class="university-alert" id="staff-alert" role="status" aria-live="polite" hidden></div>
          <section class="staff-notifications" id="staff-notifications" aria-label="Notifications" hidden></section>
          <section class="staff-welcome"><div><div class="eyebrow">ESPACE PERSONNEL</div><h1>Bonjour, <span id="staff-greeting">…</span></h1><p id="staff-context">Chargement de votre périmètre…</p></div></section>
          <section class="staff-stats" aria-label="Résumé de votre espace">
            <article class="university-stat"><span class="university-stat-icon">✉</span><div><strong id="staff-open-count">0</strong><span id="staff-open-label">Réclamations à traiter</span></div></article>
            <article class="university-stat"><span class="university-stat-icon stat-green">▤</span><div><strong id="staff-assignment-count">0</strong><span id="staff-assignment-label">Attributions</span></div></article>
          </section>
          <section class="management-card staff-assignment-section" id="mes-attributions"><div class="university-section-heading"><span class="form-kicker">MON PÉRIMÈTRE</span><h2 id="assignments-title">Mes attributions</h2><p id="assignments-description">Les éléments confiés par l’administration de votre université.</p></div><div class="staff-assignment-list" id="staff-assignments"><div class="catalog-empty">Chargement…</div></div></section>
          <section class="management-card staff-claims-section" id="reclamations"><div class="university-section-heading"><span class="form-kicker">DOSSIERS DE MON PÉRIMÈTRE</span><h2>Réclamations de notes</h2><p id="staff-claims-description">Consultez les demandes liées à votre filière ou aux matières qui vous sont confiées.</p></div>
            <div class="staff-claims-toolbar"><label>Rechercher<input id="staff-claim-search" type="search" placeholder="Étudiant, matière ou numéro" /></label><label>Statut<select id="staff-claim-status"><option value="all">Tous les statuts</option></select></label></div>
            <p class="claims-count" id="staff-claims-count" aria-live="polite">Chargement des réclamations…</p>
            <div class="claims-list" id="staff-claims"><div class="catalog-empty">Chargement…</div></div>
          </section>
        </main>
      </div>
    </div>
  </body>
</html>
