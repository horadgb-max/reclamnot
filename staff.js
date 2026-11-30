const staffAlert = document.querySelector('#staff-alert');
const roleLabels = { secretariat: 'Secrétariat', teacher: 'Professeur' };
const statusLabels = {
  submitted: 'Nouvelle', under_review: 'En cours d’examen', waiting_for_student: 'En attente de l’étudiant',
  waiting_for_staff: 'En attente du professeur', decided: 'Décision rendue', closed: 'Clôturée', rejected: 'Rejetée',
};
let staffInstitutionId = new URLSearchParams(window.location.search).get('institution_id') || '';
let staffClaims = [];
let staffRole = '';

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[character]);
}

function staffNotify(message, kind = 'success') {
  staffAlert.textContent = message;
  staffAlert.dataset.kind = kind;
  staffAlert.hidden = false;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function claimDate(value) {
  if (!value) return '—';
  const date = new Date(String(value).replace(' ', 'T'));
  return Number.isNaN(date.valueOf()) ? '—' : new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

async function loadStaffSpace() {
  try {
    const query = staffInstitutionId ? `?institution_id=${encodeURIComponent(staffInstitutionId)}` : '';
    const response = await fetch(`./api/staff-data.php${query}`, { cache: 'no-store' });
    const data = await response.json().catch(() => ({}));
    if (response.status === 401) {
      window.location.replace('auth.php?mode=login');
      return;
    }
    if (!response.ok) throw new Error(data.message || 'Votre espace personnel est indisponible.');
    staffInstitutionId = data.institution.id;
    const role = data.staff.role;
    staffRole = role;
    const roleLabel = roleLabels[role] || 'Personnel universitaire';
    document.querySelector('#staff-name').textContent = data.staff.name;
    document.querySelector('#staff-greeting').textContent = data.staff.name.split(' ')[0];
    document.querySelector('#staff-avatar').textContent = data.staff.name.trim().charAt(0).toUpperCase() || 'P';
    document.querySelector('#staff-role').textContent = roleLabel;
    document.querySelector('#staff-role-chip').textContent = roleLabel;
    document.querySelector('#staff-institution').textContent = data.institution.name;
    document.querySelector('#staff-context').textContent = `${data.institution.name} · ${roleLabel}`;
    document.querySelector('#staff-claims-description').textContent = role === 'teacher'
      ? 'Ouvrez chaque dossier transmis par le secrétariat, vérifiez l’évaluation et envoyez votre avis interne. L’étudiant ne verra pas cet avis.'
      : 'Ouvrez un dossier pour le transmettre au professeur associé à la matière, puis répondre à l’étudiant après son retour.';
    document.querySelector('#staff-open-label').textContent = role === 'teacher' ? 'Avis à transmettre' : 'Réclamations à traiter';
    renderStaffNotifications(Array.isArray(data.notifications) ? data.notifications : []);

    const assignments = Array.isArray(data.assignments) ? data.assignments : [];
    document.querySelector('#staff-assignment-count').textContent = assignments.length;
    document.querySelector('#staff-assignment-label').textContent = role === 'teacher' ? 'Matières attribuées' : 'Filières de l’université';
    document.querySelector('#assignments-title').textContent = role === 'teacher' ? 'Mes matières' : 'Toutes les filières';
    document.querySelector('#assignments-description').textContent = role === 'teacher'
      ? 'Les cours et niveaux qui vous sont attribués par l’administration.' : 'Le secrétariat suit toutes les filières de l’université.';
    document.querySelector('#staff-assignments').innerHTML = assignments.length
      ? (role === 'teacher'
        ? assignments.map((item) => `<article class="staff-assignment-card"><span class="staff-assignment-icon">▧</span><div><strong>${escapeHtml(item.subject_name)}</strong><small>${escapeHtml(item.program_name)} · ${escapeHtml(item.year_level)} · S${escapeHtml(item.semester)}</small></div><span class="staff-assignment-year">${escapeHtml(item.academic_year)}</span></article>`).join('')
        : assignments.map((item) => `<article class="staff-assignment-card"><span class="staff-assignment-icon">▤</span><div><strong>${escapeHtml(item.name)}</strong><small>Code ${escapeHtml(item.code)} · Réclamations des étudiants de cette filière</small></div></article>`).join(''))
      : `<div class="catalog-empty"><strong>Aucune attribution active</strong>${role === 'teacher' ? 'Demandez à l’administrateur de vérifier le code d’invitation et la matière associée.' : 'Demandez à l’administrateur de vérifier le code d’invitation et la filière associée.'}</div>`;

    staffClaims = Array.isArray(data.claims) ? data.claims : [];
    const openCount = staffClaims.filter((claim) => ['submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff'].includes(claim.status)).length;
    document.querySelector('#staff-open-count').textContent = openCount;
    document.querySelector('#staff-claim-count').textContent = openCount;
    const statusFilter = document.querySelector('#staff-claim-status');
    statusFilter.replaceChildren(new Option('Tous les statuts', 'all'));
    for (const [value, label] of Object.entries(statusLabels)) statusFilter.add(new Option(label, value));
    renderStaffClaims();
  } catch (error) {
    staffNotify(error.message, 'error');
    document.querySelector('#staff-assignments').innerHTML = '<div class="catalog-empty">Impossible de charger vos attributions.</div>';
    document.querySelector('#staff-claims').innerHTML = '<div class="catalog-empty">Impossible de charger les réclamations.</div>';
  }
}

function renderStaffClaims() {
  const search = document.querySelector('#staff-claim-search').value.trim().toLocaleLowerCase('fr');
  const status = document.querySelector('#staff-claim-status').value;
  const filtered = staffClaims.filter((claim) => {
    const text = [claim.student_name, claim.student_number, claim.program_name, claim.year_level, claim.subject_name, claim.subject_code, claim.assessment_name, claim.claim_title, claim.reason].join(' ').toLocaleLowerCase('fr');
    return (!search || text.includes(search)) && (status === 'all' || claim.status === status);
  });
  document.querySelector('#staff-claims-count').textContent = `${filtered.length} réclamation${filtered.length > 1 ? 's' : ''}${filtered.length !== staffClaims.length ? ` sur ${staffClaims.length}` : ''}`;
  const container = document.querySelector('#staff-claims');
  if (!filtered.length) {
    container.innerHTML = staffClaims.length
      ? '<div class="catalog-empty"><strong>Aucune demande correspondante</strong>Modifiez les filtres ou la recherche.</div>'
      : (staffRole === 'teacher'
        ? '<div class="catalog-empty"><strong>Aucune réclamation en attente de votre avis</strong>Les dossiers transmis par le responsable apparaîtront ici. Vous recevrez aussi une notification dans cet espace.</div>'
        : '<div class="catalog-empty"><strong>Aucune réclamation dans votre périmètre</strong>Les demandes liées à vos attributions apparaîtront ici.</div>');
    return;
  }
  container.innerHTML = filtered.map((claim) => {
    const grade = claim.claim_type === 'bulletin' ? 'Bulletin concerné'
      : (claim.grade_value === null ? (claim.claim_title || 'Évaluation renseignée par l’étudiant') : `${Number(claim.grade_value).toLocaleString('fr-FR')} / ${Number(claim.grade_max).toLocaleString('fr-FR')}`);
    const typeLabel = { exam: 'Examen', assignment: 'Devoir', bulletin: 'Bulletin' }[claim.claim_type] || 'Réclamation';
    const selectedStatus = claim.status === 'submitted' ? 'under_review' : claim.status;
    const terminal = ['decided', 'rejected'].includes(selectedStatus);
    const staffNotes = (claim.staff_notes || []).map((item) => `<div class="claim-decision staff-internal-note"><small>${item.author_role === 'teacher' ? 'Retour du professeur' : (Number(item.visible_to_student) ? 'Message envoyé à l’étudiant' : 'Note interne')} · ${escapeHtml(item.author_name)} · ${escapeHtml(claimDate(item.created_at))}</small><p>${escapeHtml(item.body)}</p></div>`).join('');
    const decisionAlreadyInNotes = (claim.staff_notes || []).some((item) => Number(item.visible_to_student) && item.body === claim.decision);
    const hasTeacherReply = (claim.staff_notes || []).some((item) => item.author_role === 'teacher');
    const availableTeachers = claim.available_teachers || [];
    const routing = staffRole === 'teacher' ? '' : (availableTeachers.length
      ? `<form class="claim-update-form claim-routing-form" data-assign-teacher data-claim-id="${escapeHtml(claim.id)}"><label>Transmettre au professeur<select name="teacher_membership_id" required><option value="">Choisir le professeur</option>${availableTeachers.map((teacher) => `<option value="${escapeHtml(teacher.membership_id)}" ${teacher.membership_id === claim.assigned_to_membership_id ? 'selected' : ''}>${escapeHtml(teacher.full_name)}${teacher.membership_id === claim.assigned_to_membership_id ? ' · en charge' : ''}</option>`).join('')}</select></label><button class="button button-primary" type="submit">${claim.assigned_teacher ? 'Transmettre ou réattribuer' : 'Transmettre au professeur'} <span aria-hidden="true">→</span></button></form>`
      : '<p class="teacher-review-hint">Aucun professeur actif n’est attribué à cette matière. Demandez à l’administrateur d’inviter un professeur avant la transmission.</p>');
    const followup = staffRole === 'teacher'
      ? `<p class="teacher-review-hint">Votre avis sera transmis au secrétariat et ne sera pas visible par l’étudiant.</p><form class="claim-update-form teacher-review-form" data-teacher-review data-claim-id="${escapeHtml(claim.id)}"><label>Votre avis pédagogique<textarea name="note" required minlength="10" maxlength="4000" placeholder="Indiquez votre vérification de la note et les éléments utiles au secrétariat."></textarea></label><button class="button button-primary" type="submit">Transmettre mon avis <span aria-hidden="true">→</span></button></form>`
      : `<form class="claim-update-form" data-staff-claim-form data-claim-id="${escapeHtml(claim.id)}"><label>Mettre le dossier à jour<select name="status" required>${Object.entries(statusLabels).filter(([value]) => value !== 'submitted').map(([value, label]) => `<option value="${value}" ${value === selectedStatus ? 'selected' : ''} ${value === 'waiting_for_staff' && !claim.assigned_to_membership_id && claim.status !== value ? 'disabled' : ''} ${['decided', 'rejected'].includes(value) && !hasTeacherReply && claim.status !== value ? 'disabled' : ''}>${label}</option>`).join('')}</select></label><label>Message pour l’étudiant<textarea name="note" maxlength="4000" ${terminal ? 'required minlength="10"' : ''} placeholder="${terminal ? 'Expliquez la décision (10 caractères minimum).' : 'Précision facultative à communiquer à l’étudiant.'}">${escapeHtml(claim.decision || '')}</textarea></label><button class="button button-primary" type="submit">Enregistrer le suivi <span aria-hidden="true">→</span></button></form>`;
    const claimLabel = claim.claim_type === 'bulletin' ? `Bulletin · ${claim.subject_name}`
      : `${typeLabel} · ${claim.subject_name} · ${claim.assessment_name || claim.claim_title || ''}`;
    const openForManager = staffRole === 'secretariat' && ['submitted', 'under_review'].includes(claim.status);
    const openForTeacher = staffRole === 'teacher' && claim.status === 'waiting_for_staff';
    return `<details class="claim-card" data-claim-card="${escapeHtml(claim.id)}" ${openForManager || openForTeacher ? 'open' : ''}><summary class="claim-summary"><span class="claim-summary-main"><strong>${escapeHtml(claim.student_name)}</strong><small>${escapeHtml(claimLabel)}</small></span><span class="claim-summary-meta"><span class="claim-status status-${escapeHtml(claim.status)}">${escapeHtml(statusLabels[claim.status] || claim.status)}</span><small>${escapeHtml(claimDate(claim.submitted_at))}</small></span></summary>
      <div class="claim-body"><div class="claim-context"><span><small>Étudiant</small><strong>${escapeHtml(claim.student_number)} · ${escapeHtml(claim.program_name)} · ${escapeHtml(claim.year_level)}</strong></span><span><small>Élément concerné</small><strong>${escapeHtml(grade)}${claim.semester ? ` · S${escapeHtml(claim.semester)}` : ''} · ${escapeHtml(claim.academic_year)}</strong></span><span><small>Délai de réponse</small><strong>${escapeHtml(claim.due_at ? claimDate(claim.due_at) : 'Non défini')}</strong></span></div>
      <div class="claim-reason"><small>Motif de l’étudiant</small><p>${escapeHtml(claim.reason)}</p></div>${claim.assigned_teacher ? `<p class="teacher-review-hint">${claim.status === 'waiting_for_staff' ? `En attente du retour de ${escapeHtml(claim.assigned_teacher)}.` : `Avis reçu de ${escapeHtml(claim.assigned_teacher)}.`}</p>` : ''}${claim.decision && !decisionAlreadyInNotes ? `<div class="claim-decision"><small>Dernier message transmis à l’étudiant</small><p>${escapeHtml(claim.decision)}</p></div>` : ''}${staffNotes}${routing}${followup}</div></details>`;
  }).join('');
}

function renderStaffNotifications(notifications) {
  const container = document.querySelector('#staff-notifications');
  container.hidden = notifications.length === 0;
  container.innerHTML = notifications.map((item) => `<article class="staff-notification"><div><strong>${escapeHtml(item.title)}</strong><p>${escapeHtml(item.body)}</p><small>${escapeHtml(claimDate(item.created_at))}</small></div><button type="button" data-open-notice="${escapeHtml(item.claim_id || '')}">Ouvrir le dossier</button></article>`).join('');
}

document.querySelector('#staff-notifications').addEventListener('click', (event) => {
  const button = event.target.closest('[data-open-notice]');
  if (!button || !button.dataset.openNotice) return;
  const claimCard = [...document.querySelectorAll('[data-claim-card]')].find((card) => card.dataset.claimCard === button.dataset.openNotice);
  if (claimCard) {
    claimCard.open = true;
    claimCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
});

document.querySelector('#staff-claim-search').addEventListener('input', renderStaffClaims);
document.querySelector('#staff-claim-status').addEventListener('change', renderStaffClaims);
document.querySelector('#staff-claims').addEventListener('change', (event) => {
  const select = event.target.closest('select[name="status"]');
  if (!select) return;
  const note = select.closest('form').querySelector('textarea[name="note"]');
  const terminal = ['decided', 'rejected'].includes(select.value);
  note.required = terminal;
  note.minLength = terminal ? 10 : 0;
  note.placeholder = terminal ? 'Expliquez la décision (10 caractères minimum).' : 'Précision facultative à communiquer à l’étudiant.';
});
document.querySelector('#staff-claims').addEventListener('submit', async (event) => {
  const teacherForm = event.target.closest('[data-teacher-review]');
  if (teacherForm) {
    event.preventDefault();
    if (!teacherForm.reportValidity()) return;
    const button = teacherForm.querySelector('[type="submit"]');
    button.disabled = true;
    button.textContent = 'Transmission…';
    try {
      const payload = Object.fromEntries(new FormData(teacherForm).entries());
      payload.claim_id = teacherForm.dataset.claimId;
      payload.institution_id = staffInstitutionId;
      const response = await fetch('./api/staff-review.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'Votre avis n’a pas pu être transmis.');
      staffNotify(result.message);
      await loadStaffSpace();
    } catch (error) {
      staffNotify(error.message, 'error');
      button.disabled = false;
      button.innerHTML = 'Transmettre mon avis <span aria-hidden="true">→</span>';
    }
    return;
  }
  const assignmentForm = event.target.closest('[data-assign-teacher]');
  if (assignmentForm) {
    event.preventDefault();
    if (!assignmentForm.reportValidity()) return;
    const button = assignmentForm.querySelector('[type="submit"]');
    button.disabled = true;
    button.textContent = 'Transmission…';
    try {
      const payload = Object.fromEntries(new FormData(assignmentForm).entries());
      payload.action = 'assign_teacher';
      payload.claim_id = assignmentForm.dataset.claimId;
      payload.institution_id = staffInstitutionId;
      const response = await fetch('./api/university-claim-action.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'La réclamation n’a pas pu être transmise.');
      staffNotify(result.message);
      await loadStaffSpace();
    } catch (error) {
      staffNotify(error.message, 'error');
      button.disabled = false;
      button.innerHTML = 'Transmettre au professeur <span aria-hidden="true">→</span>';
    }
    return;
  }
  const form = event.target.closest('[data-staff-claim-form]');
  if (!form) return;
  event.preventDefault();
  if (!form.reportValidity()) return;
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  button.textContent = 'Enregistrement…';
  try {
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.claim_id = form.dataset.claimId;
    payload.institution_id = staffInstitutionId;
    const response = await fetch('./api/university-claim-action.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'La mise à jour a échoué.');
    staffNotify(result.message);
    await loadStaffSpace();
  } catch (error) {
    staffNotify(error.message, 'error');
    button.disabled = false;
    button.innerHTML = 'Enregistrer le suivi <span aria-hidden="true">→</span>';
  }
});

document.querySelector('#staff-logout').addEventListener('click', async () => {
  try { await fetch('./api/logout.php', { method: 'POST' }); } finally { window.location.replace('index.html'); }
});

loadStaffSpace();
