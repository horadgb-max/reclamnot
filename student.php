<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#f8f8f6" />
    <title>Mon espace étudiant — Reclamnot</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="nav-actions.css" />
    <link rel="stylesheet" href="student.css" />
    <link rel="stylesheet" href="student-notifications.css" />
    <link rel="stylesheet" href="student-follow-up.css" />
    <link rel="stylesheet" href="student-claim-form.css" />
    <link rel="stylesheet" href="student-portal.css" />
    <link rel="stylesheet" href="student-payment.css" />
    <link rel="stylesheet" href="voice-assistant.css" />
    <script src="student.js" defer></script>
    <script src="voice-assistant.js?v=20261129-voice-v3" defer></script>
  </head>
  <body class="student-page">
    <div class="student-layout">
      <aside class="student-sidebar" aria-label="Espace étudiant">
        <a class="brand student-sidebar-brand" href="index.html" aria-label="Reclamnot, accueil"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>reclamnot<span class="brand-period">.</span></span></a>
        <section class="student-profile-card" aria-label="Profil étudiant">
          <label class="student-avatar-wrap" for="student-photo-input" title="Choisir une photo de profil" tabindex="0">
            <span id="student-avatar-fallback" class="student-avatar-fallback">É</span>
            <img id="student-avatar-image" alt="Photo de profil" hidden />
            <span class="student-avatar-edit" aria-hidden="true">＋</span>
          </label>
          <input id="student-photo-input" class="visually-hidden" type="file" accept="image/png,image/jpeg,image/webp" />
          <strong id="profile-name">Chargement…</strong>
          <dl class="student-profile-details">
            <div><dt>Matricule</dt><dd id="profile-number">—</dd></div>
            <div><dt>Université</dt><dd id="profile-institution">—</dd></div>
            <div><dt>Filière</dt><dd id="profile-program">—</dd></div>
            <div><dt>Niveau</dt><dd id="profile-level">—</dd></div>
            <div><dt>Année</dt><dd id="profile-year">—</dd></div>
            <div><dt>E-mail</dt><dd id="profile-email">—</dd></div>
          </dl>
          <small class="photo-local-note">La photo est conservée sur cet appareil.</small>
        </section>
        <nav class="student-sidebar-menu" aria-label="Navigation de l’espace étudiant">
          <span class="student-sidebar-caption">MON ESPACE</span>
          <a href="#student-dashboard">Vue d’ensemble</a>
          <a href="#new-claim">Déposer une réclamation</a>
          <a href="#claims-section">Mes réclamations</a>
          <a href="#results-section">Mes notes</a>
        </nav>
        <button id="logout-button" class="student-sidebar-logout" type="button" data-student-logout>Déconnexion <span aria-hidden="true">↗</span></button>
      </aside>
      <div class="student-workspace">
        <header class="student-topbar"><span>Espace étudiant</span><div class="student-topbar-actions"><label class="institution-picker" id="institution-picker-wrap" hidden><span>Établissement</span><select id="institution-picker" aria-label="Choisir un établissement"></select></label><button class="student-top-logout" type="button" data-student-logout>Déconnexion <span aria-hidden="true">↗</span></button></div></header>
        <main class="student-main">
      <section class="student-welcome" id="student-dashboard">
        <div><div class="eyebrow"><span class="eyebrow-star" aria-hidden="true">✳</span> VOTRE DOSSIER UNIVERSITAIRE</div><h1>Bonjour, <span id="student-name">…</span></h1><p id="student-context">Chargement de votre espace étudiant…</p><p class="student-welcome-message">Consultez vos notes, déposez une réclamation et suivez chaque réponse au même endroit.</p></div>
        <a class="student-primary-link" href="#new-claim">Déposer une réclamation <span aria-hidden="true">→</span></a>
      </section>
      <div class="student-alert" id="student-alert" role="status" aria-live="polite" hidden></div>
      <section class="student-notifications" id="student-notifications" aria-label="Nouvelles de vos réclamations" hidden></section>
      <section class="student-claim-panel" id="new-claim" aria-labelledby="claim-title">
        <div class="student-claim-heading"><span class="form-kicker">FAIRE UNE DEMANDE</span><h2 id="claim-title">Déposer une réclamation</h2><p>Choisissez une matière et le type de réclamation. Le secrétariat suivra le dossier et le transmettra au professeur concerné. L’administrateur de l’université supervise le traitement.</p></div>
        <form id="claim-form" class="student-claim-form">
          <label for="claim-type">Type de réclamation</label>
          <select id="claim-type" name="claim_type" required><option value="">Choisir le type</option><option value="exam">Examen</option><option value="assignment">Devoir</option><option value="bulletin">Bulletin</option></select>
          <label for="claim-subject">Matière concernée</label>
          <select id="claim-subject" name="program_curriculum_id" required disabled><option value="">Chargement des matières…</option></select>
          <div id="claim-evaluation-wrap"><label for="claim-evaluation">Évaluation concernée</label>
            <input id="claim-evaluation" name="evaluation_name" type="text" maxlength="180" placeholder="Ex. Examen final, devoir 2" required />
          </div>
          <label for="claim-reason">Précisions (facultatif)</label>
          <textarea id="claim-reason" name="reason" maxlength="4000" placeholder="Ajoutez les détails qui peuvent aider à examiner votre demande…"></textarea>
          <div class="claim-form-footer"><small>Chaque réclamation passe par un paiement simulé de 1 500 FCFA. Aucun argent réel ne sera débité.</small><button class="button button-primary" type="submit" disabled>Continuer <span aria-hidden="true">→</span></button></div>
          <p class="student-claim-availability" id="student-claim-availability" aria-live="polite">Chargement des notes éligibles…</p>
          <div class="claim-message" id="claim-message" role="status" aria-live="polite" hidden></div>
        </form>
      </section>
      <section class="student-stats" aria-label="Résumé de votre dossier">
        <article class="student-stat"><span class="stat-icon">▤</span><div><strong id="stat-results">—</strong><span>Notes publiées</span></div></article>
        <article class="student-stat"><span class="stat-icon stat-icon-green">◷</span><div><strong id="stat-active">—</strong><span>Réclamations en cours</span></div></article>
        <article class="student-stat"><span class="stat-icon stat-icon-blue">✓</span><div><strong id="stat-closed">—</strong><span>Réclamations traitées</span></div></article>
      </section>
      <section class="student-section" id="claims-section">
        <div class="section-title"><div><span class="form-kicker">SUIVI DE VOS DOSSIERS</span><h2>Mes réclamations</h2><p>Retrouvez le statut, votre demande et les réponses communiquées par l’université.</p></div><span class="result-count" id="claim-count">0 dossier</span></div>
        <div class="student-claims-list" id="student-claims-list" aria-live="polite"><div class="student-loading">Chargement de vos réclamations…</div></div>
      </section>
      <section class="student-section" id="results-section">
        <div class="section-title"><div><span class="form-kicker">RÉSULTATS ET DEMANDES</span><h2>Mes notes</h2><p>Choisissez une note dans le formulaire ci-dessus ou utilisez « Choisir cette note ». La demande est envoyée au secrétariat, qui la transmet au professeur.</p></div><span class="result-count" id="result-count">0 résultat</span></div>
        <div class="results-list" id="results-list" aria-live="polite"><div class="student-loading">Chargement de vos notes…</div></div>
      </section>
      <p class="student-footnote">Les notes et les demandes affichées sont celles enregistrées par votre établissement. Pour une erreur dans votre dossier, contactez le service de scolarité.</p>
        </main>
      </div>
    </div>
    <dialog id="payment-dialog" class="payment-dialog" aria-labelledby="payment-title">
      <form method="dialog" class="payment-modal">
        <button class="payment-close" value="cancel" aria-label="Fermer">×</button>
        <span class="form-kicker">PAIEMENT DE DÉMONSTRATION</span>
        <h2 id="payment-title">Confirmer votre réclamation</h2>
        <p id="payment-summary">Vérifiez les informations avant de simuler le paiement.</p>
        <div class="payment-amount"><span>Montant à payer</span><strong>1 500 FCFA</strong></div>
        <p class="payment-demo-note">Simulation uniquement : aucun service de paiement réel n’est connecté et aucun débit ne sera effectué.</p>
        <div class="payment-actions"><button type="submit" value="cancel" class="payment-cancel">Annuler</button><button type="button" id="simulate-payment" class="button button-primary">Simuler le paiement</button></div>
        <div id="payment-status" class="payment-status" role="status" aria-live="polite" hidden></div>
      </form>
    </dialog>
  </body>
</html>
