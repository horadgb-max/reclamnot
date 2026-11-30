const authTabs = document.querySelectorAll('[data-auth-mode]');
const authPanels = {
  login: document.querySelector('#login-panel'),
  register: document.querySelector('#register-panel'),
};
const profileButtons = document.querySelectorAll('[data-profile]');
const registerForms = document.querySelectorAll('[data-register-form]');
const studentInstitution = document.querySelector('#student-institution');
const studentProgramYear = document.querySelector('#student-program-year');
const studentCatalogNote = document.querySelector('#student-catalog-note');
const studentRegisterSubmit = document.querySelector('#student-register-submit');
const loginMessage = document.querySelector('#login-message');
const registerMessage = document.querySelector('#register-message');

function showMessage(element, message, kind = 'success') {
  if (!element) return;
  element.textContent = message;
  element.dataset.kind = kind;
  element.hidden = false;
}

function clearMessage(element) {
  if (!element) return;
  element.textContent = '';
  element.hidden = true;
  delete element.dataset.kind;
}

function setAuthMode(mode) {
  for (const tab of authTabs) {
    const active = tab.dataset.authMode === mode;
    tab.classList.toggle('is-active', active);
    tab.setAttribute('aria-selected', String(active));
  }
  for (const [name, panel] of Object.entries(authPanels)) {
    if (panel) panel.hidden = name !== mode;
  }
  clearMessage(loginMessage);
  clearMessage(registerMessage);
  const params = new URLSearchParams(window.location.search);
  params.set('mode', mode);
  window.history.replaceState({}, '', `${window.location.pathname}?${params.toString()}`);
}

function setProfile(profile) {
  for (const button of profileButtons) {
    const active = button.dataset.profile === profile;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-pressed', String(active));
  }
  for (const form of registerForms) {
    form.hidden = form.dataset.registerForm !== profile;
  }
  const params = new URLSearchParams(window.location.search);
  params.set('profile', profile);
  window.history.replaceState({}, '', `${window.location.pathname}?${params.toString()}`);
  clearMessage(registerMessage);
}

async function readJsonResponse(response) {
  const result = await response.json().catch(() => null);
  if (!result || typeof result !== 'object') {
    throw new Error('Le serveur a renvoyé une réponse inattendue. Actualisez la page puis réessayez.');
  }
  if (!response.ok) throw new Error(result.message || 'La demande n’a pas abouti.');
  return result;
}

function openUserSpace(result, memberships) {
  if (result.is_platform_admin) {
    window.location.replace('platform-admin.php');
    return true;
  }
  if (memberships.length !== 1) return false;
  const membership = memberships[0];
  if (membership.role === 'student') {
    window.location.replace(`student.php?institution_id=${encodeURIComponent(membership.institution_id || '')}`);
    return true;
  }
  if (membership.role === 'institution_admin') {
    window.location.replace(`university.php?institution_id=${encodeURIComponent(membership.institution_id || '')}`);
    return true;
  }
  if (['secretariat', 'teacher', 'program_manager'].includes(membership.role)) {
    window.location.replace(`staff.php?institution_id=${encodeURIComponent(membership.institution_id || '')}`);
    return true;
  }
  return false;
}

function showAvailableSpaces(result, memberships) {
  clearMessage(loginMessage);
  const greeting = result.user?.name ? `Bonjour ${result.user.name}. ` : '';
  const summary = document.createElement('p');
  summary.textContent = `${result.message || 'Connexion réussie.'} ${greeting}`;
  loginMessage.append(summary);

  const spaces = [...memberships];
  if (result.is_platform_admin) spaces.unshift({ role: 'platform_admin', institution_name: 'Administration générale de Reclamnot' });
  if (!spaces.length) {
    summary.textContent = 'La connexion a réussi, mais aucun espace utilisateur n’a été renvoyé pour ce compte. Déconnectez-vous puis reconnectez-vous; si le problème persiste, demandez à l’administrateur de vérifier le rôle associé à votre compte.';
    loginMessage.dataset.kind = 'error';
    loginMessage.hidden = false;
    return;
  }

  const list = document.createElement('div');
  list.className = 'login-space-list';
  const labels = { student: 'Espace étudiant', institution_admin: 'Administration universitaire', secretariat: 'Espace du secrétariat', program_manager: 'Espace du secrétariat', teacher: 'Espace professeur', platform_admin: 'Administration générale' };
  for (const membership of spaces) {
    let href = '';
    if (membership.role === 'platform_admin') href = 'platform-admin.php';
    else if (membership.role === 'student') href = `student.php?institution_id=${encodeURIComponent(membership.institution_id || '')}`;
    else if (membership.role === 'institution_admin') href = `university.php?institution_id=${encodeURIComponent(membership.institution_id || '')}`;
    else if (['secretariat', 'program_manager', 'teacher'].includes(membership.role)) href = `staff.php?institution_id=${encodeURIComponent(membership.institution_id || '')}`;
    const link = document.createElement(href ? 'a' : 'span');
    if (href) link.href = href;
    link.className = href ? 'login-space-link' : 'login-space-link is-unavailable';
    link.textContent = `${labels[membership.role] || 'Espace'}${membership.institution_name ? ` · ${membership.institution_name}` : ''}`;
    list.append(link);
  }
  loginMessage.append(list);
  loginMessage.hidden = false;
}

async function loadInstitutions() {
  if (!studentInstitution) return;
  try {
    const response = await fetch('./api/catalogs.php', { cache: 'no-store' });
    const result = await readJsonResponse(response);
    const institutions = Array.isArray(result.institutions) ? result.institutions : [];
    if (studentRegisterSubmit) studentRegisterSubmit.disabled = true;
    studentInstitution.replaceChildren(new Option(
      institutions.length ? 'Choisissez votre université' : 'Aucune université configurée pour l’instant',
      '',
    ));

    for (const institution of institutions) {
      const kind = institution.kind === 'public' ? 'Université publique' : 'Université privée';
      studentInstitution.add(new Option(`${institution.name} · ${kind}`, institution.id));
    }

    if (studentCatalogNote) {
      studentCatalogNote.textContent = institutions.length
        ? 'Votre compte devra être activé par votre université avant la première connexion.'
        : 'Les inscriptions étudiantes seront disponibles après l’ajout des universités et de leurs filières.';
      studentCatalogNote.hidden = false;
    }
  } catch (error) {
    studentInstitution.replaceChildren(new Option('Liste momentanément indisponible', ''));
    if (studentCatalogNote) {
      studentCatalogNote.textContent = 'Impossible de charger les universités. Réessayez dans un moment.';
      studentCatalogNote.hidden = false;
    }
    if (studentRegisterSubmit) studentRegisterSubmit.disabled = true;
  }
}

studentInstitution?.addEventListener('change', async () => {
  if (!studentProgramYear) return;
  const institutionId = studentInstitution.value;
  studentProgramYear.disabled = true;
  if (studentRegisterSubmit) studentRegisterSubmit.disabled = true;
  studentProgramYear.replaceChildren(new Option('Chargement des filières…', ''));
  if (!institutionId) {
    studentProgramYear.replaceChildren(new Option('Choisissez d’abord l’université', ''));
    return;
  }

  try {
    const response = await fetch(`./api/catalogs.php?institution_id=${encodeURIComponent(institutionId)}`, { cache: 'no-store' });
    const result = await readJsonResponse(response);
    const programYears = Array.isArray(result.program_years) ? result.program_years : [];
    studentProgramYear.replaceChildren(new Option(
      programYears.length ? 'Choisissez votre filière et niveau' : 'Aucune filière configurée',
      '',
    ));
    for (const item of programYears) {
      studentProgramYear.add(new Option(`${item.program_name} · ${item.year_level} · ${item.academic_year}`, item.id));
    }
    studentProgramYear.disabled = programYears.length === 0;
    if (studentRegisterSubmit) studentRegisterSubmit.disabled = programYears.length === 0;
  } catch {
    studentProgramYear.replaceChildren(new Option('Filières momentanément indisponibles', ''));
    studentProgramYear.disabled = true;
    if (studentRegisterSubmit) studentRegisterSubmit.disabled = true;
  }
});

for (const tab of authTabs) {
  tab.addEventListener('click', () => setAuthMode(tab.dataset.authMode));
}
for (const button of document.querySelectorAll('[data-switch-mode]')) {
  button.addEventListener('click', () => setAuthMode(button.dataset.switchMode));
}
for (const button of profileButtons) {
  button.addEventListener('click', () => setProfile(button.dataset.profile));
}

document.querySelector('#login-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearMessage(loginMessage);
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const submit = form.querySelector('[type="submit"]');
  const data = Object.fromEntries(new FormData(form).entries());
  submit.disabled = true;
  submit.textContent = 'Connexion…';

  try {
    const response = await fetch('./api/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data),
    });
    const result = await readJsonResponse(response);
    let memberships = Array.isArray(result.memberships) ? result.memberships : [];
    let spacesResult = result;
    if (!result.is_platform_admin && memberships.length === 0) {
      const spacesResponse = await fetch('./api/session-spaces.php', {
        headers: { 'Accept': 'application/json' },
        cache: 'no-store',
      });
      spacesResult = await readJsonResponse(spacesResponse);
      memberships = Array.isArray(spacesResult.memberships) ? spacesResult.memberships : [];
    }
    if (openUserSpace(spacesResult, memberships)) return;
    showAvailableSpaces(spacesResult, memberships);
  } catch (error) {
    showMessage(loginMessage, error.message, 'error');
  } finally {
    submit.disabled = false;
    submit.innerHTML = 'Se connecter <span aria-hidden="true">→</span>';
  }
});

for (const form of registerForms) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage(registerMessage);
    if (!form.reportValidity()) return;
    const submit = form.querySelector('[type="submit"]');
    const formData = Object.fromEntries(new FormData(form).entries());

    if (formData.password !== formData.password_confirmation) {
      showMessage(registerMessage, 'Les deux mots de passe ne correspondent pas.', 'error');
      return;
    }

    delete formData.password_confirmation;
    formData.type = form.dataset.registerForm;
    submit.disabled = true;
    submit.textContent = 'Envoi…';

    try {
      const response = await fetch('./api/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(formData),
      });
      const result = await readJsonResponse(response);
      showMessage(registerMessage, result.message);
      if (form.dataset.registerForm === 'staff' || form.dataset.registerForm === 'university') {
        form.reset();
        window.setTimeout(() => setAuthMode('login'), 1200);
      }
    } catch (error) {
      showMessage(registerMessage, error.message, 'error');
    } finally {
      submit.disabled = false;
      const labels = {
        student: 'Envoyer ma demande',
        staff: 'Créer mon compte personnel',
        university: 'Créer l’espace universitaire',
      };
      submit.innerHTML = `${labels[form.dataset.registerForm]} <span aria-hidden="true">→</span>`;
    }
  });
}

const initialMode = new URLSearchParams(window.location.search).get('mode') === 'register' ? 'register' : 'login';
const requestedProfile = new URLSearchParams(window.location.search).get('profile');
const initialProfile = ['student', 'staff', 'university'].includes(requestedProfile) ? requestedProfile : 'student';
setAuthMode(initialMode);
setProfile(initialProfile);
loadInstitutions();
