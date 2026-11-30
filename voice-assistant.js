(() => {
  const recognitionApi = window.SpeechRecognition || window.webkitSpeechRecognition;
  const synth = window.speechSynthesis;
  const root = document.createElement('div');
  root.className = 'voice-assistant';
  root.innerHTML = `
    <button class="voice-launcher" type="button" aria-expanded="false" aria-controls="voice-panel" aria-label="Ouvrir l’assistant vocal">
      <span aria-hidden="true">◖</span><span class="voice-launcher-label">Aide vocale</span>
    </button>
    <section class="voice-panel" id="voice-panel" aria-labelledby="voice-title" hidden>
      <div class="voice-panel-heading"><div><span class="voice-kicker">RECLAMNOT · ASSISTANT</span><h2 id="voice-title">Comment puis-je vous aider ?</h2></div><button class="voice-close" type="button" aria-label="Fermer l’assistant">×</button></div>
      <p class="voice-intro">Écoutez les consignes de cette page ou dites où vous souhaitez aller.</p>
      <div class="voice-actions"><button class="voice-read" type="button"><span aria-hidden="true">▶</span> Écouter les consignes</button><button class="voice-listen" type="button" ${recognitionApi ? '' : 'disabled'}><span aria-hidden="true">🎙</span> Parler</button></div>
      <button class="voice-stop" type="button" hidden>Arrêter la voix</button>
      <div class="voice-conversation" aria-live="polite"><p class="voice-transcript" hidden></p><p class="voice-answer" hidden></p><button class="voice-repeat" type="button" hidden>Répéter la réponse</button></div>
      <p class="voice-status" role="status" aria-live="polite">${recognitionApi ? 'Exemples : « déposer une réclamation », « mes réclamations », « ouvrir la FAQ ».' : 'La reconnaissance vocale n’est pas disponible dans ce navigateur. Vous pouvez écouter les consignes.'}</p>
      <p class="voice-privacy">Le navigateur peut traiter la voix en ligne. Ne dictez pas d’information personnelle.</p>
    </section>`;
  document.body.append(root);

  const launcher = root.querySelector('.voice-launcher');
  const panel = root.querySelector('.voice-panel');
  const close = root.querySelector('.voice-close');
  const listen = root.querySelector('.voice-listen');
  const read = root.querySelector('.voice-read');
  const stop = root.querySelector('.voice-stop');
  const transcript = root.querySelector('.voice-transcript');
  const answer = root.querySelector('.voice-answer');
  const repeat = root.querySelector('.voice-repeat');
  const status = root.querySelector('.voice-status');
  let recognition = null;
  let lastSpokenText = '';

  const normalized = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9 ]/g, ' ').replace(/\s+/g, ' ').trim();
  const setStatus = (message) => { status.textContent = message; };

  function openPanel(open) {
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', String(open));
    launcher.setAttribute('aria-label', open ? 'Fermer l’assistant vocal' : 'Ouvrir l’assistant vocal');
    if (open) root.classList.add('is-open');
    else root.classList.remove('is-open');
  }

  function say(text) {
    lastSpokenText = text;
    answer.textContent = text;
    answer.hidden = false;
    repeat.hidden = !synth;
    if (!synth) {
      setStatus('La réponse est affichée. La lecture vocale n’est pas disponible sur cet appareil.');
      return;
    }
    synth.cancel();
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = 'fr-FR';
    utterance.rate = 0.96;
    utterance.onstart = () => { stop.hidden = false; setStatus('Lecture en cours…'); };
    utterance.onend = () => { stop.hidden = true; setStatus('Lecture terminée.'); };
    utterance.onerror = () => { stop.hidden = true; setStatus('La lecture vocale est indisponible sur cet appareil.'); };
    synth.speak(utterance);
  }

  function speakAgain() {
    if (!synth || !lastSpokenText) return;
    synth.cancel();
    const utterance = new SpeechSynthesisUtterance(lastSpokenText);
    utterance.lang = 'fr-FR';
    utterance.rate = 0.96;
    utterance.onstart = () => { stop.hidden = false; setStatus('Lecture de la réponse…'); };
    utterance.onend = () => { stop.hidden = true; setStatus('Lecture terminée.'); };
    utterance.onerror = () => { stop.hidden = true; setStatus('Vérifiez le volume ou la sortie audio de votre appareil.'); };
    synth.speak(utterance);
  }

  function pageInstructions() {
    const title = document.querySelector('main h1, main h2, .auth-intro h1')?.innerText?.replace(/\s+/g, ' ').trim();
    const intro = [...document.querySelectorAll('main .eyebrow, main .section-heading p, main .page-heading p, main .university-section-heading p, main .student-claim-heading p, .auth-intro > p')]
      .filter((element) => element.offsetParent !== null)
      .map((element) => element.innerText.replace(/\s+/g, ' ').trim())
      .filter((text) => text && !/^bonjour/i.test(text))
      .slice(0, 5);
    const faq = document.querySelector('#faq');
    const faqBounds = faq?.getBoundingClientRect();
    if (faq && faqBounds && faqBounds.top < window.innerHeight && faqBounds.bottom > 0) {
      const items = [...faq.querySelectorAll('details')].slice(0, 5).map((item) => {
        const question = item.querySelector('summary')?.innerText.trim();
        const answer = item.querySelector('p')?.innerText.trim();
        return question && answer ? `${question} ${answer}` : '';
      }).filter(Boolean);
      return ['Questions fréquentes de Reclamnot.', ...items].join(' ');
    }
    return [title, ...intro].filter(Boolean).join('. ') || 'Bienvenue sur Reclamnot. Utilisez le menu de votre espace pour accéder aux fonctions disponibles.';
  }

  function navigateTo(target) {
    if (!target) return false;
    if (target instanceof HTMLElement) {
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      target.focus?.({ preventScroll: true });
      return true;
    }
    if (typeof target === 'string' && target.startsWith('#')) {
      const element = document.querySelector(target);
      if (!element) return false;
      element.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return true;
    }
    return false;
  }

  function findMenuItem(words) {
    const candidates = [...document.querySelectorAll('nav a, nav button, [data-university-view], [data-open-view]')];
    return candidates.find((item) => {
      const label = normalized(item.innerText || item.getAttribute('aria-label') || '');
      return words.some((word) => label.includes(word));
    });
  }

  function runCommand(command) {
    const text = normalized(command);
    let destination = null;
    let response = '';

    if (/(faq|questions frequentes|aide)/.test(text)) {
      destination = document.querySelector('#faq') || (location.pathname.endsWith('index.html') ? document.querySelector('#fonctionnement') : null);
      if (destination) response = 'Je vous ouvre la rubrique d’aide.';
      else {
        window.location.href = 'index.html#faq';
        response = 'Ouverture de la foire aux questions.';
      }
    } else if (/(deposer|faire|envoyer|nouvelle).*(reclamation)|(reclamation).*(deposer|nouvelle)/.test(text)) {
      destination = document.querySelector('#new-claim') || findMenuItem(['reclamation']);
      response = destination ? 'Voici le formulaire pour déposer une réclamation.' : 'Connectez-vous à votre espace étudiant pour déposer une réclamation.';
    } else if (/(mes reclamations|suivi|mes demandes|dossiers)/.test(text)) {
      destination = document.querySelector('#claims-section, #reclamations, #activity') || findMenuItem(['reclamation']);
      response = destination ? 'Voici la rubrique de suivi des réclamations.' : 'La rubrique de suivi est accessible après connexion.';
    } else if (/(mes notes|resultats|notes)/.test(text)) {
      destination = document.querySelector('#results-section') || findMenuItem(['matiere', 'filiere']);
      response = destination ? 'Voici la rubrique des notes.' : 'La rubrique des notes est disponible dans l’espace étudiant.';
    } else if (/(connexion|se connecter|inscription|creer un compte)/.test(text)) {
      if (document.querySelector('[data-auth-mode]')) {
        const mode = /inscription|creer un compte/.test(text) ? 'register' : 'login';
        document.querySelector(`[data-auth-mode="${mode}"]`)?.click();
        response = mode === 'register' ? 'Voici le formulaire d’inscription.' : 'Voici le formulaire de connexion.';
      } else {
        window.location.href = /inscription|creer un compte/.test(text) ? 'auth.php?mode=register' : 'auth.php?mode=login';
        response = /inscription|creer un compte/.test(text) ? 'Ouverture de la page d’inscription.' : 'Ouverture de la page de connexion.';
      }
    } else if (/(annee|annees universitaires)/.test(text)) {
      destination = findMenuItem(['annee universitaire']);
      response = destination ? 'J’ouvre la gestion des années universitaires.' : 'Cette fonction est réservée à l’administration universitaire.';
    } else if (/(filiere|filieres|licence)/.test(text)) {
      destination = findMenuItem(['filiere', 'attributions']);
      response = destination ? 'Voici les filières ou attributions de votre espace.' : 'Les filières sont accessibles depuis l’espace de votre université.';
    } else if (/(matiere|matieres|cours)/.test(text)) {
      destination = findMenuItem(['matiere']);
      response = destination ? 'J’ouvre la gestion des matières.' : 'Les matières concernées apparaissent dans le formulaire de réclamation ou dans vos attributions.';
    } else if (/(personnel|professeur|secretariat|secretaire)/.test(text)) {
      destination = findMenuItem(['personnel', 'attributions']);
      response = destination ? 'Voici la rubrique du personnel ou des attributions.' : 'Cette rubrique est disponible dans l’espace de gestion universitaire.';
    } else if (/(universite|etablissements)/.test(text)) {
      destination = document.querySelector('#universites, #institutions') || findMenuItem(['universite']);
      response = destination ? 'Voici la rubrique des universités.' : 'Les universités sont gérées par leurs administrateurs.';
    } else if (/(accueil|page d accueil|retour)/.test(text)) {
      if (!location.pathname.endsWith('index.html')) window.location.href = 'index.html';
      else destination = document.querySelector('#accueil');
      response = 'Retour à l’accueil de Reclamnot.';
    } else {
      response = 'Je n’ai pas reconnu cette commande. Essayez « déposer une réclamation », « mes notes », « ouvrir la FAQ » ou « accueil ». ';
    }

    if (destination instanceof HTMLButtonElement) destination.click();
    else if (destination) navigateTo(destination);
    say(response);
    if (!synth) setStatus(response);
  }

  launcher.addEventListener('click', () => openPanel(panel.hidden));
  close.addEventListener('click', () => openPanel(false));
  read.addEventListener('click', () => say(pageInstructions()));
  repeat.addEventListener('click', speakAgain);
  stop.addEventListener('click', () => { synth?.cancel(); stop.hidden = true; setStatus('Lecture arrêtée.'); });

  if (recognitionApi) {
    listen.addEventListener('click', () => {
      if (recognition) {
        recognition.stop();
        return;
      }
      recognition = new recognitionApi();
      recognition.lang = 'fr-FR';
      recognition.interimResults = false;
      recognition.maxAlternatives = 1;
      recognition.onstart = () => { listen.classList.add('is-listening'); listen.innerHTML = '<span aria-hidden="true">●</span> Je vous écoute…'; setStatus('Parlez maintenant.'); };
      recognition.onresult = (event) => {
        const command = event.results?.[0]?.[0]?.transcript || '';
        if (command) {
          transcript.textContent = `Vous avez dit : « ${command} »`;
          transcript.hidden = false;
          runCommand(command);
        } else {
          setStatus('Je n’ai pas compris la demande. Essayez une commande courte comme « mes notes ».');
        }
      };
      recognition.onerror = (event) => {
        const messages = {
          'not-allowed': 'Accès au micro refusé. Autorisez le micro dans les réglages du navigateur.',
          'service-not-allowed': 'La reconnaissance locale en français n’est pas disponible. Vérifiez la prise en charge de votre navigateur.',
          'language-not-supported': 'La reconnaissance vocale française n’est pas disponible sur cet appareil.',
          'no-speech': 'Aucune parole entendue. Cliquez sur « Parler » pour réessayer.',
          'network': 'Le service vocal du navigateur est momentanément indisponible.',
        };
        const message = messages[event.error] || 'La commande vocale n’a pas pu être comprise. Réessayez.';
        answer.textContent = message;
        answer.hidden = false;
        setStatus(message);
      };
      recognition.onend = () => {
        recognition = null;
        listen.classList.remove('is-listening');
        listen.innerHTML = '<span aria-hidden="true">🎙</span> Parler';
      };
      try { recognition.start(); }
      catch { recognition = null; setStatus('Le micro ne peut pas démarrer. Réessayez dans un instant.'); }
    });
  }
})();
