<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#f8f8f6" />
    <title>Administration générale — Reclamnot</title>
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="university.css" />
    <link rel="stylesheet" href="platform-admin.css" />
    <link rel="stylesheet" href="voice-assistant.css" />
    <script src="platform-admin.js" defer></script>
    <script src="voice-assistant.js?v=20261129-voice-v3" defer></script>
  </head>
  <body class="university-page">
    <div class="university-layout">
      <aside class="university-sidebar" aria-label="Administration de la plateforme">
        <a class="brand sidebar-brand" href="index.html" aria-label="Reclamnot, accueil"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>reclamnot<span class="brand-period">.</span></span></a>
        <div class="sidebar-profile"><div class="admin-avatar" id="platform-avatar">A</div><div class="admin-profile-copy"><strong id="platform-name">Chargement…</strong><span>Administrateur général</span><small>Plateforme Reclamnot</small></div></div>
        <nav class="university-menu" aria-label="Fonctions"><span class="menu-caption">PLATEFORME</span><a class="menu-item is-active" href="#overview"><span class="menu-icon">▦</span>Vue d’ensemble</a><a class="menu-item" href="#institutions"><span class="menu-icon">⌂</span>Universités</a><a class="menu-item" href="#activity"><span class="menu-icon">✉</span>Réclamations</a></nav>
        <div class="sidebar-bottom"><span class="sidebar-status"><i></i> Accès général actif</span><button id="platform-logout" class="sidebar-logout" type="button"><span>↗</span> Déconnexion</button></div>
      </aside>
      <div class="university-workspace">
        <header class="workspace-topbar"><span>Administration générale de Reclamnot</span><span class="university-kind">Toutes les universités</span></header>
        <main class="university-main platform-main">
          <div class="university-alert" id="platform-alert" role="status" aria-live="polite" hidden></div>
          <section class="page-heading" id="overview"><div><div class="eyebrow">PILOTAGE DE LA PLATEFORME</div><h1>Bonjour, <span id="platform-greeting">…</span></h1><p>Suivez les établissements, les comptes et l’activité des réclamations sur Reclamnot.</p></div><span class="page-heading-mark">RN</span></section>
          <section class="university-stats platform-stats" aria-label="Indicateurs généraux">
            <article class="university-stat"><span class="university-stat-icon">⌂</span><div><strong id="stat-institutions">—</strong><span>Universités actives</span></div></article>
            <article class="university-stat"><span class="university-stat-icon stat-green">♙</span><div><strong id="stat-students">—</strong><span>Étudiants actifs</span></div></article>
            <article class="university-stat"><span class="university-stat-icon stat-yellow">✉</span><div><strong id="stat-open-claims">—</strong><span>Réclamations en cours</span></div></article>
            <article class="university-stat"><span class="university-stat-icon">◎</span><div><strong id="stat-total-claims">—</strong><span>Réclamations au total</span></div></article>
          </section>
          <section class="management-card platform-section" id="institutions"><div class="university-section-heading"><span class="form-kicker">ÉTABLISSEMENTS</span><h2>Universités inscrites</h2><p>Consultez leur activité et activez ou suspendez leur accès à Reclamnot.</p></div><div class="platform-table-wrap"><table class="platform-table"><thead><tr><th>Université</th><th>Type</th><th>Comptes actifs</th><th>Réclamations</th><th>État</th><th>Action</th></tr></thead><tbody id="platform-institutions"><tr><td colspan="6" class="catalog-empty">Chargement des universités…</td></tr></tbody></table></div></section>
          <section class="management-card platform-section" id="activity"><div class="university-section-heading"><span class="form-kicker">SUIVI GLOBAL</span><h2>Réclamations récentes</h2><p>Vue de supervision par établissement et par statut.</p></div><div class="platform-table-wrap"><table class="platform-table"><thead><tr><th>Étudiant</th><th>Université</th><th>Matière</th><th>Demande</th><th>Statut</th><th>Date</th></tr></thead><tbody id="platform-claims"><tr><td colspan="6" class="catalog-empty">Chargement des réclamations…</td></tr></tbody></table></div></section>
        </main>
      </div>
    </div>
  </body>
</html>
