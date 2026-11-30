const studentName = document.querySelector('#student-name');
const studentContext = document.querySelector('#student-context');
const resultsList = document.querySelector('#results-list');
const claimsList = document.querySelector('#student-claims-list');
const studentAlert = document.querySelector('#student-alert');
const institutionPicker = document.querySelector('#institution-picker');
const institutionPickerWrap = document.querySelector('#institution-picker-wrap');
const claimForm = document.querySelector('#claim-form');
const claimMessage = document.querySelector('#claim-message');
const claimTypeSelect = document.querySelector('#claim-type');
const claimSubjectSelect = document.querySelector('#claim-subject');
const claimEvaluationInput = document.querySelector('#claim-evaluation');
const claimEvaluationWrap = document.querySelector('#claim-evaluation-wrap');
const paymentDialog = document.querySelector('#payment-dialog');
const paymentStatus = document.querySelector('#payment-status');
let currentInstitutionId = new URLSearchParams(window.location.search).get('institution_id') || '';
let messagesByClaim = {};
let studentResults = [];
let pendingClaim = null;
let selectedResultId = '';

const statusLabels = {
  submitted: 'Reçue par la filière', under_review: 'En cours d’examen', waiting_for_student: 'Action demandée',
  waiting_for_staff: 'En attente du professeur', decided: 'Décision rendue', closed: 'Clôturée', rejected: 'Rejetée',
};

function showAlert(message, kind = 'info') {
  studentAlert.textContent = message;
  studentAlert.dataset.kind = kind;
  studentAlert.hidden = false;
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[character]);
}

function dateLabel(value) {
  if (!value) return '';
  const date = new Date(value.replace(' ', 'T'));
  return Number.isNaN(date.valueOf()) ? '' : new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(date);
}

function updateClaimSubmitState() {
  const submit = claimForm.querySelector('[type="submit"]');
  const type = claimTypeSelect.value;
  const subjectReady = Boolean(claimSubjectSelect.value) && !claimSubjectSelect.disabled;
  const evaluationReady = type === 'bulletin' || Boolean(claimEvaluationInput.value.trim());
  submit.disabled = !type || !subjectReady || !evaluationReady;
}

function matchesClaimType(assessmentType, claimType) {
  const value = String(assessmentType || '').toLocaleLowerCase('fr');
  return claimType === 'exam'
    ? ['exam', 'examen', 'contrôle', 'controle', 'composition', 'partiel', 'test'].some((term) => value.includes(term))
    : ['devoir', 'assignment', 'homework', 'travail', 'projet', 'exercice'].some((term) => value.includes(term));
}

function updateClaimOptions() {
  const type = claimTypeSelect.value;
  claimEvaluationWrap.hidden = !type || type === 'bulletin';
  claimEvaluationInput.required = Boolean(type && type !== 'bulletin');
  if (type === 'bulletin') {
    claimEvaluationInput.value = '';
    selectedResultId = '';
  }
  updateClaimSubmitState();
}

function showStudentPhoto(data) {
  const key = `reclamnot-student-photo:${data.institution.id}:${data.student.number}`;
  const image = document.querySelector('#student-avatar-image');
  const fallback = document.querySelector('#student-avatar-fallback');
  fallback.textContent = data.student.name.trim().split(/\s+/).map((part) => part[0]).slice(0, 2).join('').toUpperCase() || 'É';
  let saved = '';
  try { saved = localStorage.getItem(key) || ''; } catch { /* Le profil reste utilisable sans stockage local. */ }
  image.hidden = !saved;
  image.src = saved || '';
  fallback.hidden = Boolean(saved);
  document.querySelector('.student-avatar-wrap').onkeydown = (event) => {
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      document.querySelector('#student-photo-input').click();
    }
  };
  document.querySelector('#student-photo-input').onchange = (event) => {
    const file = event.target.files?.[0];
    if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 4_000_000) {
      showAlert('Choisissez une photo JPG, PNG ou WEBP de 4 Mo maximum.', 'error');
      event.target.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      const photo = new Image();
      photo.onload = () => {
        const scale = Math.min(1, 480 / Math.max(photo.width, photo.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(photo.width * scale));
        canvas.height = Math.max(1, Math.round(photo.height * scale));
        canvas.getContext('2d').drawImage(photo, 0, 0, canvas.width, canvas.height);
        const encoded = canvas.toDataURL('image/webp', 0.78);
        try {
          localStorage.setItem(key, encoded);
          image.src = encoded;
          image.hidden = false;
          fallback.hidden = true;
        } catch {
          showAlert('La photo ne peut pas être conservée sur cet appareil.', 'error');
        }
      };
      photo.src = String(reader.result);
    };
    reader.readAsDataURL(file);
  };
}

async function loadStudentSpace() {
  resultsList.innerHTML = '<div class="student-loading">Chargement de vos notes…</div>';
  try {
    const query = currentInstitutionId ? `?institution_id=${encodeURIComponent(currentInstitutionId)}` : '';
    const response = await fetch(`./api/student-data.php${query}`, { cache: 'no-store' });
    const data = await response.json().catch(() => ({}));
    if (response.status === 401) {
      window.location.replace('auth.php?mode=login');
      return;
    }
    if (!response.ok) throw new Error(data.message || 'Impossible de charger votre espace étudiant.');

    currentInstitutionId = data.institution.id;
    messagesByClaim = data.claim_messages || {};
    renderNotifications(data.notifications || []);
    studentName.textContent = data.student.name.split(' ')[0];
    studentContext.textContent = `${data.institution.name} · ${data.program.name} · ${data.program.year_level} · ${data.program.academic_year} · N° ${data.student.number}`;
    document.querySelector('#profile-name').textContent = data.student.name;
    document.querySelector('#profile-number').textContent = data.student.number;
    document.querySelector('#profile-institution').textContent = data.institution.name;
    document.querySelector('#profile-program').textContent = data.program.name;
    document.querySelector('#profile-level').textContent = data.program.year_level;
    document.querySelector('#profile-year').textContent = data.program.academic_year;
    document.querySelector('#profile-email').textContent = data.student.email;
    showStudentPhoto(data);
    const memberships = Array.isArray(data.memberships) ? data.memberships : [];
    if (memberships.length > 1) {
      institutionPickerWrap.hidden = false;
      institutionPicker.replaceChildren(...memberships.map((item) => new Option(item.institution_name, item.institution_id)));
      institutionPicker.value = currentInstitutionId;
    }
    studentResults = Array.isArray(data.results) ? data.results : [];
    const subjects = Array.isArray(data.subjects) ? data.subjects : [];
    const claims = Array.isArray(data.claims) ? data.claims : [];
    renderResults(studentResults, subjects, claims);
    renderClaims(claims);
  } catch (error) {
    resultsList.innerHTML = '<div class="empty-results"><strong>Espace indisponible</strong>Votre dossier n’a pas pu être chargé. Réessayez dans quelques instants.</div>';
    showAlert(error.message, 'error');
  }
}

function renderResults(results, subjects = [], claims = []) {
  const activeStatuses = new Set(['submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff']);
  const closedStatuses = new Set(['decided', 'closed', 'rejected']);
  document.querySelector('#stat-results').textContent = results.length;
  document.querySelector('#stat-active').textContent = claims.filter((claim) => activeStatuses.has(claim.claim_status)).length;
  document.querySelector('#stat-closed').textContent = claims.filter((claim) => closedStatuses.has(claim.claim_status)).length;
  document.querySelector('#result-count').textContent = `${results.length} ${results.length > 1 ? 'résultats' : 'résultat'}`;
  const availableSubjects = subjects.length ? subjects : [...new Map(results.map((item) => [item.program_curriculum_id, {
    program_curriculum_id: item.program_curriculum_id, subject_name: item.subject_name, semester: item.semester,
  }])).values()];
  claimSubjectSelect.replaceChildren(new Option(availableSubjects.length ? 'Choisissez une matière' : 'Aucune matière dans votre filière', ''));
  for (const subject of availableSubjects) claimSubjectSelect.add(new Option(`${subject.subject_name} · S${subject.semester}`, subject.program_curriculum_id));
  claimSubjectSelect.disabled = availableSubjects.length === 0;
  updateClaimOptions();
  updateClaimSubmitState();
  document.querySelector('#student-claim-availability').textContent = availableSubjects.length
    ? 'Examen ou devoir : saisissez le nom de l’évaluation. Bulletin : choisissez la matière concernée.'
    : 'Votre université n’a pas encore renseigné de matière pour votre niveau. Contactez l’administration pour compléter le programme.';
  if (!results.length) {
    resultsList.innerHTML = '<div class="empty-results"><strong>Aucune note publiée pour le moment</strong>Le formulaire de réclamation restera ici. Une note publiée et encore dans le délai devra être sélectionnée avant l’envoi.</div>';
    showAlert('Votre espace est prêt. Aucune note n’a encore été publiée dans votre dossier.', 'info');
    return;
  }
  studentAlert.hidden = true;
  resultsList.innerHTML = results.map((item) => {
    const claimExists = Boolean(item.claim_id);
    const status = statusLabels[item.claim_status] || '';
    const dates = [item.assessment_type, `Semestre ${item.semester}`, `Publiée le ${dateLabel(item.published_at)}`].filter(Boolean);
    let right = '';
    if (claimExists) {
      right = `<span class="status-pill status-${escapeHtml(item.claim_status)}">${escapeHtml(status)}</span><button class="claim-button claim-track-button" type="button" data-follow-claim="${escapeHtml(item.claim_id)}">Suivre ce dossier</button>`;
    } else if (item.claimable) {
      right = `<button class="claim-button" type="button" data-claim-result="${escapeHtml(item.result_id)}">Choisir cette note</button><span class="claim-reason-note">Réclamation possible jusqu’au ${dateLabel(item.claim_deadline_at)}</span>`;
    } else {
      right = `<button class="claim-button" type="button" disabled>Réclamation indisponible</button><span class="claim-reason-note">${escapeHtml(item.claimability_reason)}</span>`;
    }
    return `<article class="result-card"><div><h3 class="result-subject">${escapeHtml(item.subject_name)} <span class="subject-code">${escapeHtml(item.subject_code)}</span></h3><div class="result-meta"><span>${escapeHtml(item.assessment_name)}</span>${dates.slice(1).map((date) => `<span>${escapeHtml(date)}</span>`).join('')}</div><div class="result-grade"><strong>${escapeHtml(Number(item.grade_value).toLocaleString('fr-FR'))}</strong><span>/ ${escapeHtml(Number(item.grade_max).toLocaleString('fr-FR'))}</span></div></div><div class="result-right">${right}</div></article>`;
  }).join('');
}

function renderClaims(claims) {
  document.querySelector('#claim-count').textContent = `${claims.length} ${claims.length > 1 ? 'dossiers' : 'dossier'}`;
  if (!claims.length) {
    claimsList.innerHTML = '<div class="empty-results"><strong>Aucune réclamation déposée</strong>Vos demandes et leurs réponses apparaîtront ici après l’envoi d’une réclamation.<a class="empty-claim-link" href="#new-claim">Commencer une réclamation <span aria-hidden="true">→</span></a></div>';
    return;
  }
  claimsList.innerHTML = claims.map((item) => {
    const status = statusLabels[item.claim_status] || item.claim_status;
    const messages = messagesByClaim[item.claim_id] || [];
    const decision = item.decision && !messages.some((message) => message.body === item.decision)
      ? `<article class="claim-public-message"><div><strong>Décision de l’université</strong><time>${dateLabel(item.decided_at)}</time></div><p>${escapeHtml(item.decision)}</p></article>` : '';
    const replies = messages.length
      ? messages.map((message) => `<article class="claim-public-message"><div><strong>${escapeHtml(message.author_name)}</strong><time>${dateLabel(message.created_at)}</time></div><p>${escapeHtml(message.body)}</p></article>`).join('')
      : '<p class="claim-no-message">Votre demande a été envoyée. Vous verrez ici les messages de suivi.</p>';
    const typeLabel = { exam: 'Examen', assignment: 'Devoir', bulletin: 'Bulletin' }[item.claim_type] || 'Réclamation';
    const claimTitle = item.claim_type === 'bulletin'
      ? `Bulletin · ${item.subject_name}`
      : `${typeLabel} · ${item.subject_name} · ${item.assessment_name || item.claim_title || ''}`;
    const semester = item.semester ? ` · Semestre ${item.semester}` : '';
    return `<details class="student-claim-card" id="claim-${escapeHtml(item.claim_id)}"><summary><span class="student-claim-card-main"><strong>${escapeHtml(claimTitle)}</strong><small>${dateLabel(item.submitted_at)}${semester}</small></span><span class="student-claim-card-status status-pill status-${escapeHtml(item.claim_status)}">${escapeHtml(status)}</span></summary><div class="student-claim-card-body"><p class="claim-student-reason"><strong>Précisions transmises</strong><span>${escapeHtml(item.claim_reason || 'Aucune précision ajoutée.')}</span></p><p class="claim-payment-receipt">Paiement simulé : ${Number(item.payment_amount || 0).toLocaleString('fr-FR')} FCFA</p><div class="claim-reply-list">${replies}${decision}</div></div></details>`;
  }).join('');
}

function renderNotifications(notifications) {
  const container = document.querySelector('#student-notifications');
  container.hidden = notifications.length === 0;
  container.innerHTML = notifications.map((item) => `<article class="student-notification"><span class="student-notification-icon">✉</span><div><strong>${escapeHtml(item.title)}</strong><p>${escapeHtml(item.body)}</p><small>${dateLabel(item.created_at)}</small></div></article>`).join('');
}

resultsList.addEventListener('click', (event) => {
  const trackButton = event.target.closest('[data-follow-claim]');
  if (trackButton) {
    const card = document.getElementById(`claim-${trackButton.dataset.followClaim}`);
    if (card) {
      card.open = true;
      card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return;
  }
  const button = event.target.closest('[data-claim-result]');
  if (!button) return;
  const chosen = studentResults.find((item) => item.result_id === button.dataset.claimResult);
  if (chosen) {
    claimTypeSelect.value = matchesClaimType(chosen.assessment_type, 'exam') ? 'exam' : 'assignment';
    claimSubjectSelect.value = chosen.program_curriculum_id;
    selectedResultId = chosen.result_id;
    claimEvaluationInput.value = chosen.assessment_name;
    updateClaimOptions();
  }
  updateClaimSubmitState();
  claimEvaluationInput.focus();
  document.querySelector('.student-claim-panel').scrollIntoView({ behavior: 'smooth', block: 'center' });
  claimMessage.hidden = true;
});

claimTypeSelect.addEventListener('change', () => { selectedResultId = ''; claimEvaluationInput.value = ''; updateClaimOptions(); });
claimSubjectSelect.addEventListener('change', () => { selectedResultId = ''; claimEvaluationInput.value = ''; updateClaimOptions(); });
claimEvaluationInput.addEventListener('input', () => { selectedResultId = ''; updateClaimSubmitState(); });
document.querySelector('#claim-reason').addEventListener('input', updateClaimSubmitState);

claimForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (!claimForm.reportValidity()) return;
  pendingClaim = {
    claim_type: claimTypeSelect.value,
    program_curriculum_id: claimSubjectSelect.value,
    result_id: claimTypeSelect.value === 'bulletin' ? '' : selectedResultId,
    evaluation_name: claimTypeSelect.value === 'bulletin' ? '' : claimEvaluationInput.value.trim(),
    reason: document.querySelector('#claim-reason').value.trim(),
    institution_id: currentInstitutionId,
    payment_confirmed: true,
  };
  const subjectLabel = claimSubjectSelect.selectedOptions[0]?.textContent || 'la matière choisie';
  const kindLabel = claimTypeSelect.selectedOptions[0]?.textContent || 'réclamation';
  const evaluationLabel = claimTypeSelect.value === 'bulletin' ? '' : ` · ${claimEvaluationInput.value.trim()}`;
  document.querySelector('#payment-summary').textContent = `${kindLabel} — ${subjectLabel}${evaluationLabel}. Le secrétariat de votre université recevra la demande après la simulation du paiement.`;
  paymentStatus.hidden = true;
  paymentDialog.showModal();
});

document.querySelector('#simulate-payment').addEventListener('click', async (event) => {
  if (!pendingClaim) return;
  const submit = claimForm.querySelector('[type="submit"]');
  submit.disabled = true;
  const payButton = event.currentTarget;
  payButton.disabled = true;
  payButton.textContent = 'Simulation en cours…';
  claimMessage.hidden = true;
  try {
    const response = await fetch('./api/student-claim.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(pendingClaim),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'La réclamation n’a pas pu être envoyée.');
    paymentStatus.textContent = 'Paiement simulé avec succès. Votre réclamation a été enregistrée.';
    paymentStatus.dataset.kind = 'success';
    paymentStatus.hidden = false;
    claimMessage.textContent = result.message;
    claimMessage.dataset.kind = 'success';
    claimMessage.hidden = false;
    pendingClaim = null;
    window.setTimeout(() => { paymentDialog.close(); claimForm.reset(); selectedResultId = ''; updateClaimOptions(); updateClaimSubmitState(); loadStudentSpace(); }, 1200);
  } catch (error) {
    paymentStatus.textContent = error.message;
    paymentStatus.dataset.kind = 'error';
    paymentStatus.hidden = false;
  } finally {
    submit.disabled = false;
    payButton.disabled = false;
    payButton.textContent = 'Simuler le paiement';
    updateClaimSubmitState();
  }
});

institutionPicker.addEventListener('change', () => {
  currentInstitutionId = institutionPicker.value;
  const url = new URL(window.location.href);
  url.searchParams.set('institution_id', currentInstitutionId);
  window.history.replaceState({}, '', url);
  loadStudentSpace();
});

for (const button of document.querySelectorAll('[data-student-logout]')) {
  button.addEventListener('click', async () => {
    button.disabled = true;
    try { await fetch('./api/logout.php', { method: 'POST' }); } finally { window.location.replace('index.html'); }
  });
}

loadStudentSpace();
