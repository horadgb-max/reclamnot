<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#f8f8f6" />
    <title>Créer l’accès général — Reclamnot</title>
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="auth.css" />
    <link rel="stylesheet" href="platform-admin.css" />
    <link rel="stylesheet" href="voice-assistant.css" />
    <script src="platform-admin-setup.js" defer></script>
    <script src="voice-assistant.js?v=20261129-voice-v3" defer></script>
  </head>
  <body class="auth-page">
    <main class="auth-shell platform-setup-shell">
      <a class="brand" href="index.html" aria-label="Reclamnot, accueil"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>reclamnot<span class="brand-period">.</span></span></a>
      <section class="auth-card platform-setup-card">
        <div class="eyebrow">ACCÈS UNIQUE À LA PLATEFORME</div>
        <h1>Créer le compte administrateur général</h1>
        <p>Ce compte supervise toutes les universités et réclamations. Cette création n’est possible qu’une seule fois. En local, elle est réservée à l’ordinateur qui héberge Reclamnot ; sur Vercel, une clé temporaire est nécessaire.</p>
        <div class="university-alert" id="setup-message" role="status" aria-live="polite" hidden></div>
        <form id="platform-setup-form" class="university-form">
          <label for="setup-key">Clé temporaire de création sur Vercel <span class="label-hint">laisser vide en local</span></label><input id="setup-key" name="setup_key" type="password" autocomplete="off" />
          <label for="setup-name">Nom complet</label><input id="setup-name" name="full_name" autocomplete="name" required maxlength="180" />
          <label for="setup-email">Adresse e-mail de connexion</label><input id="setup-email" name="email" type="email" autocomplete="email" required maxlength="254" />
          <label for="setup-password">Mot de passe</label><input id="setup-password" name="password" type="password" autocomplete="new-password" minlength="12" required /><small>12 caractères minimum</small>
          <button class="button button-primary" type="submit">Créer mon compte <span aria-hidden="true">→</span></button>
        </form>
        <a class="platform-setup-login" href="auth.php?mode=login">J’ai déjà un compte, me connecter</a>
      </section>
    </main>
  </body>
</html>
