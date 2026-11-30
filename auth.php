<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#f8f8f6" />
    <title>Connexion et inscription — Reclamnot</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="nav-actions.css" />
    <link rel="stylesheet" href="auth.css" />
    <link rel="stylesheet" href="voice-assistant.css" />
    <script src="auth.js?v=20261129-session-space-fallback" defer></script>
    <script src="voice-assistant.js?v=20261129-voice-v3" defer></script>
  </head>
  <body class="auth-page">
    <header class="site-header auth-header">
      <div class="nav-wrap">
        <a class="brand" href="index.html" aria-label="Reclamnot, accueil"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>reclamnot<span class="brand-period">.</span></span></a>
        <a class="back-home" href="index.html">← <span>Retour à l’accueil</span></a>
      </div>
    </header>

    <main class="auth-main">
      <section class="auth-intro">
        <div class="eyebrow"><span class="eyebrow-star" aria-hidden="true">✳</span> UN ESPACE POUR CHAQUE RÔLE</div>
        <h1>Retrouvez votre<br /><span>espace Reclamnot.</span></h1>
        <p>Une seule connexion. Votre compte vous dirige vers l’espace adapté à votre rôle et à votre université.</p>
        <div class="auth-benefits"><div><span>01</span><p><b>Étudiants</b><br />Déposez et suivez vos demandes.</p></div><div><span>02</span><p><b>Personnel universitaire</b><br />Examinez et traitez les dossiers.</p></div></div>
        <a class="auth-how-link" href="index.html#fonctionnement">Comprendre le fonctionnement <span aria-hidden="true">↗</span></a>
      </section>

      <section class="auth-card" aria-label="Formulaire de connexion ou d’inscription">
        <div class="auth-tabs" role="tablist" aria-label="Choisir une action">
          <button class="auth-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="login-panel" data-auth-mode="login">Se connecter</button>
          <button class="auth-tab" type="button" role="tab" aria-selected="false" aria-controls="register-panel" data-auth-mode="register">S’inscrire</button>
        </div>

        <section class="auth-panel" id="login-panel" role="tabpanel">
          <div class="form-heading"><span class="form-kicker">BON RETOUR</span><h2>Connexion</h2><p>Utilisez la même connexion, quel que soit votre rôle.</p></div>
          <form id="login-form" novalidate>
            <label for="login-email">Adresse e-mail</label>
            <input id="login-email" name="email" type="email" autocomplete="username" placeholder="nom@exemple.com" required maxlength="254" />
            <label for="login-password">Mot de passe</label>
            <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Votre mot de passe" required />
            <button class="button button-primary auth-submit" type="submit">Se connecter <span aria-hidden="true">→</span></button>
          </form>
          <div class="auth-message" id="login-message" role="status" aria-live="polite" hidden></div>
          <p class="form-switch">Vous n’avez pas encore de compte ? <button type="button" data-switch-mode="register">Créer un compte</button></p>
        </section>

        <section class="auth-panel" id="register-panel" role="tabpanel" hidden>
          <div class="form-heading"><span class="form-kicker">REJOINDRE RECLAMNOT</span><h2>Créer un compte</h2><p>Choisissez votre profil pour afficher les informations utiles.</p></div>
          <div class="profile-choice" role="group" aria-label="Type de profil">
            <button class="profile-choice-button is-active" type="button" aria-pressed="true" data-profile="student"><span class="choice-icon">É</span><span><b>Étudiant</b><small>Inscription avec numéro étudiant</small></span></button>
            <button class="profile-choice-button" type="button" aria-pressed="false" data-profile="staff"><span class="choice-icon choice-staff">U</span><span><b>Personnel universitaire</b><small>Inscription avec invitation</small></span></button>
            <button class="profile-choice-button" type="button" aria-pressed="false" data-profile="university"><span class="choice-icon choice-university">+</span><span><b>Créer un espace universitaire</b><small>Inscrire un établissement</small></span></button>
          </div>

          <form id="student-register-form" data-register-form="student" novalidate>
            <label for="student-full-name">Nom et prénom</label>
            <input id="student-full-name" name="full_name" autocomplete="name" placeholder="Votre nom complet" required maxlength="180" />
            <label for="student-email">Adresse e-mail</label>
            <input id="student-email" name="email" type="email" autocomplete="email" placeholder="nom@exemple.com" required maxlength="254" />
            <label for="student-institution">Université</label>
            <select id="student-institution" name="institution_id" required><option value="">Chargement des universités…</option></select>
            <div class="form-row">
              <div><label for="student-number">Numéro étudiant</label><input id="student-number" name="student_number" placeholder="Ex. 2025-01234" required maxlength="60" /></div>
              <div><label for="student-program-year">Filière et niveau</label><select id="student-program-year" name="program_year_id" required disabled><option value="">Choisissez d’abord l’université</option></select></div>
            </div>
            <label for="student-password">Mot de passe <span class="label-hint">12 caractères minimum</span></label>
            <input id="student-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="12 caractères minimum" required />
            <label for="student-password-confirm">Confirmer le mot de passe</label>
            <input id="student-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="Saisissez-le à nouveau" required />
            <p class="form-note">Votre compte étudiant devra être activé par votre université avant la première connexion.</p>
            <button class="button button-primary auth-submit" id="student-register-submit" type="submit" disabled>Envoyer ma demande <span aria-hidden="true">→</span></button>
          </form>

          <form id="staff-register-form" data-register-form="staff" hidden novalidate>
            <label for="staff-full-name">Nom et prénom</label>
            <input id="staff-full-name" name="full_name" autocomplete="name" placeholder="Votre nom complet" required maxlength="180" />
            <label for="staff-email">Adresse e-mail de l’invitation</label>
            <input id="staff-email" name="email" type="email" autocomplete="email" placeholder="nom@universite.edu" required maxlength="254" />
            <label for="staff-invitation-code">Code d’invitation</label>
            <input id="staff-invitation-code" name="invitation_code" autocomplete="one-time-code" placeholder="Code transmis par votre université" required minlength="24" maxlength="128" />
            <label for="staff-password">Mot de passe <span class="label-hint">12 caractères minimum</span></label>
            <input id="staff-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="12 caractères minimum" required />
            <label for="staff-password-confirm">Confirmer le mot de passe</label>
            <input id="staff-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="Saisissez-le à nouveau" required />
            <p class="form-note">Le code remis par l’administrateur est obligatoire pour créer votre compte. Il détermine votre université, votre rôle et votre périmètre (filière ou matière). Sans ce code, vous ne pourrez pas vous inscrire ni vous connecter.</p>
            <button class="button button-primary auth-submit" type="submit">Créer mon compte personnel <span aria-hidden="true">→</span></button>
          </form>
          <form id="university-register-form" data-register-form="university" hidden novalidate>
            <label for="university-name">Nom de l’université</label>
            <input id="university-name" name="institution_name" autocomplete="organization" placeholder="Ex. Université de ..." required maxlength="180" />
            <label for="university-kind">Type d’établissement</label>
            <select id="university-kind" name="institution_kind" required><option value="">Choisissez le type</option><option value="public">Université publique</option><option value="private">Université privée</option></select>
            <label for="university-admin-name">Nom de l’administrateur</label>
            <input id="university-admin-name" name="full_name" autocomplete="name" placeholder="Votre nom complet" required maxlength="180" />
            <label for="university-admin-email">Adresse e-mail de l’administrateur</label>
            <input id="university-admin-email" name="email" type="email" autocomplete="email" placeholder="admin@universite.edu" required maxlength="254" />
            <label for="university-password">Mot de passe <span class="label-hint">12 caractères minimum</span></label>
            <input id="university-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="12 caractères minimum" required />
            <label for="university-password-confirm">Confirmer le mot de passe</label>
            <input id="university-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" placeholder="Saisissez-le à nouveau" required />
            <p class="form-note">La personne inscrite deviendra l’administrateur de cet espace. Elle pourra configurer l’établissement avant l’ouverture des inscriptions étudiantes.</p>
            <button class="button button-primary auth-submit" type="submit">Créer l’espace universitaire <span aria-hidden="true">→</span></button>
          </form>
          <div class="auth-message" id="register-message" role="status" aria-live="polite" hidden></div>
          <p class="form-switch">Déjà inscrit ? <button type="button" data-switch-mode="login">Se connecter</button></p>
        </section>
      </section>
    </main>

    <footer class="auth-footer"><span>© 2026 Reclamnot</span><span>Les accès sont attribués selon votre rôle et votre université.</span></footer>
  </body>
</html>
