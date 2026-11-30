const universityAlert = document.querySelector('#university-alert');
const academicYearSelect = document.querySelector('#program-academic-year');
const programYearSelect = document.querySelector('#subject-program-year');
const yearList = document.querySelector('#year-list');
const programList = document.querySelector('#program-list');
const subjectList = document.querySelector('#subject-list');
let selectedInstitutionId = new URLSearchParams(window.location.search).get('institution_id') || '';

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[character]);
}

function notify(message, kind = 'success') {
  universityAlert.textContent = message;
  universityAlert.dataset.kind = kind;
  universityAlert.hidden = false;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function showView(view) {
  for (const panel of document.querySelectorAll('[data-view-panel]')) panel.hidden = panel.dataset.viewPanel !== view;
  for (const button of document.querySelectorAll('[data-university-view]')) {
    const active = button.dataset.universityView === view;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-current', active ? 'page' : 'false');
  }
}

for (const button of document.querySelectorAll('[data-university-view]')) {
  button.addEventListener('click', () => showView(button.dataset.universityView));
}
for (const button of document.querySelectorAll('[data-open-view]')) {
  button.addEventListener('click', () => showView(button.dataset.openView));
}

async function loadUniversitySpace() {
  try {
    const query = selectedInstitutionId ? `?institution_id=${encodeURIComponent(selectedInstitutionId)}` : '';
    const response = await fetch(`./api/university-data.php${query}`, { cache: 'no-store' });
    const data = await response.json().catch(() => ({}));
    if (response.status === 401) {
      window.location.replace('auth.php?mode=login');
      return;
    }
    if (!response.ok) throw new Error(data.message || 'Votre espace universitaire est indisponible.');

    selectedInstitutionId = data.institution.id;
    const administrator = data.administrator.name;
    const years = data.academic_years || [];
    const levels = data.program_years || [];
    const programsById = new Map();
    for (const item of levels) {
      if (!programsById.has(item.program_id)) programsById.set(item.program_id, { ...item, levels: [] });
      programsById.get(item.program_id).levels.push(item);
    }
    const programs = [...programsById.values()];
    const subjectCount = levels.reduce((count, item) => count + item.subject_count, 0);
    const studentCount = levels.reduce((count, item) => count + item.student_count, 0);

    document.querySelector('#admin-name').textContent = administrator;
    document.querySelector('#admin-greeting').textContent = administrator.split(' ')[0];
    document.querySelector('#admin-avatar').textContent = administrator.trim().charAt(0).toUpperCase() || 'A';
    document.querySelector('#sidebar-university').textContent = data.institution.name;
    document.querySelector('#university-context').textContent = data.institution.name;
    document.querySelector('#university-kind').textContent = data.institution.kind === 'public' ? 'Université publique' : 'Université privée';
    document.querySelector('#stat-years').textContent = years.length;
    document.querySelector('#stat-programs').textContent = programs.length;
    const completedSteps = Number(years.length > 0) + Number(programs.length > 0) + Number(subjectCount > 0);
    document.querySelector('#setup-progress').textContent = `${completedSteps}/3`;

    academicYearSelect.replaceChildren(new Option(years.length ? 'Choisissez une année' : 'Ajoutez d’abord une année universitaire', ''));
    for (const year of years) academicYearSelect.add(new Option(year.label, year.id));
    document.querySelector('#program-submit').disabled = years.length === 0;
    programYearSelect.replaceChildren(new Option(levels.length ? 'Choisissez une filière et une année' : 'Créez d’abord une filière', ''));
    for (const item of levels) {
      programYearSelect.add(new Option(`${item.program_name} · ${item.year_level} · ${item.academic_year}`, item.id));
    }
    document.querySelector('#subject-submit').disabled = levels.length === 0;
    renderYears(years);
    renderPrograms(programs);
    renderSubjects(levels);
    try { await loadPeople(); } catch (error) { notify(error.message, 'error'); }
    try { await loadClaims(); } catch (error) { notify(error.message, 'error'); }
  } catch (error) {
    notify(error.message, 'error');
    yearList.innerHTML = '<div class="catalog-empty">Impossible de charger les données pour le moment.</div>';
    programList.innerHTML = '<div class="catalog-empty">Impossible de charger les données pour le moment.</div>';
    subjectList.innerHTML = '<div class="catalog-empty">Impossible de charger les données pour le moment.</div>';
  }
}

function renderYears(years) {
  yearList.innerHTML = years.length ? years.map((year) => `
    <article class="year-card"><div><strong>${escapeHtml(year.label)}</strong><span>Année académique enregistrée</span></div>${Number(year.is_current) ? '<span class="current-chip">Année en cours</span>' : ''}</article>
  `).join('') : '<div class="catalog-empty"><strong>Aucune année créée</strong>Ajoutez une année universitaire pour commencer.</div>';
}

function renderPrograms(programs) {
  programList.innerHTML = programs.length ? programs.map((program) => {
    const programLevels = program.levels.map((item) => `<span>${escapeHtml(item.year_level.replace(' de licence', ''))} · ${escapeHtml(item.academic_year)}</span>`).join('');
    return `<article class="program-card"><div class="program-card-top"><div><h3>${escapeHtml(program.program_name)} <small>${escapeHtml(program.program_code)}</small></h3><p>${program.levels.length} niveau${program.levels.length > 1 ? 'x' : ''} configuré${program.levels.length > 1 ? 's' : ''}</p></div><span class="duration-chip">Licence ${program.duration_years} ans</span></div><div class="program-levels">${programLevels}</div></article>`;
  }).join('') : '<div class="catalog-empty"><strong>Aucune filière créée</strong>Choisissez une durée de licence pour générer les niveaux.</div>';
}

function renderSubjects(levels) {
  subjectList.innerHTML = levels.length ? levels.map((level) => {
    const subjects = level.subjects.length ? level.subjects.map((item) => `<span class="catalog-subject">S${item.semester} · ${escapeHtml(item.name)} <small>${escapeHtml(item.code)}</small></span>`).join('') : '<span class="empty-inline">Aucune matière renseignée pour cette année.</span>';
    return `<article class="subject-level-card"><h3>${escapeHtml(level.program_name)} · ${escapeHtml(level.year_level)}</h3><p>${escapeHtml(level.academic_year)} · ${level.subject_count} matière${level.subject_count > 1 ? 's' : ''}</p><div class="level-subjects">${subjects}</div></article>`;
  }).join('') : '<div class="catalog-empty"><strong>Aucun niveau disponible</strong>Créez une filière pour ajouter les matières de chaque année.</div>';
}

async function loadPeople() {
  const response = await fetch(`./api/university-people.php?institution_id=${encodeURIComponent(selectedInstitutionId)}`, { cache: 'no-store' });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(data.message || 'Impossible de charger les utilisateurs.');
  const students = Array.isArray(data.students) ? data.students : [];
  const staff = Array.isArray(data.staff) ? data.staff : [];
  const invitations = Array.isArray(data.invitations) ? data.invitations : [];
  const pending = students.filter((student) => student.membership_status === 'invited');
  const active = students.filter((student) => student.membership_status === 'active');
  const activeStaff = staff.filter((member) => member.membership_status === 'active');
  document.querySelector('#stat-pending-students').textContent = pending.length;
  document.querySelector('#stat-students').textContent = active.length;
  document.querySelector('#stat-staff').textContent = activeStaff.length;

  const courses = Array.isArray(data.courses) ? data.courses : [];
  const courseSelect = document.querySelector('#invite-course');
  courseSelect.replaceChildren();
  for (const course of courses) {
    courseSelect.add(new Option(`${course.program_name} · ${course.year_level} · ${course.subject_name} · S${course.semester} · ${course.academic_year}`, course.id));
  }
  const assignmentCourseSelect = document.querySelector('#assignment-courses');
  assignmentCourseSelect.replaceChildren();
  for (const course of courses) assignmentCourseSelect.add(new Option(`${course.program_name} · ${course.year_level} · ${course.subject_name} · S${course.semester} · ${course.academic_year}`, course.id));
  const teachers = [...new Map(staff.filter((member) => member.role === 'teacher' && member.membership_status === 'active').map((member) => [member.membership_id, member])).values()];
  const teacherSelect = document.querySelector('#assignment-teacher');
  teacherSelect.replaceChildren(new Option(teachers.length ? 'Choisir un professeur' : 'Aucun professeur actif', ''));
  for (const teacher of teachers) teacherSelect.add(new Option(teacher.full_name, teacher.membership_id));
  renderStudents(pending, document.querySelector('#pending-students'), true);
  renderStudents(active, document.querySelector('#active-students'), false);
  renderStaff(activeStaff);
  renderInvitations(invitations);
}

function renderStudents(students, container, isPending) {
  if (!students.length) {
    container.innerHTML = `<div class="catalog-empty"><strong>${isPending ? 'Aucune demande en attente' : 'Aucun compte étudiant actif'}</strong>${isPending ? 'Les nouvelles demandes apparaîtront ici.' : 'Les étudiants activés apparaîtront ici.'}</div>`;
    return;
  }
  container.innerHTML = students.map((student) => `<article class="person-card"><div class="person-card-heading"><div><strong>${escapeHtml(student.full_name)}</strong><span>${escapeHtml(student.email)}</span></div>${isPending ? '<span class="person-status pending">À valider</span>' : '<span class="person-status active">Actif</span>'}</div><p>${escapeHtml(student.student_number)} · ${escapeHtml(student.program_name)} · ${escapeHtml(student.year_level)}</p><small>${escapeHtml(student.academic_year)}</small>${isPending ? `<div class="person-actions"><button class="person-approve" type="button" data-student-action="activate_student" data-membership="${escapeHtml(student.membership_id)}">Activer le compte</button><button class="person-reject" type="button" data-student-action="reject_student" data-membership="${escapeHtml(student.membership_id)}">Refuser</button></div>` : ''}</article>`).join('');
}

const roleNames = { institution_admin: 'Administrateur', secretariat: 'Secrétariat', teacher: 'Professeur' };
function renderStaff(staff) {
  const container = document.querySelector('#staff-members');
  const grouped = new Map();
  for (const member of staff) {
    if (!grouped.has(member.membership_id)) grouped.set(member.membership_id, { ...member, scopes: [] });
    if (member.role === 'teacher' && member.program_curriculum_id) grouped.get(member.membership_id).scopes.push(`${member.program_name} · ${member.year_level} · ${member.subject_name}`);
  }
  container.innerHTML = grouped.size ? [...grouped.values()].map((member) => {
    const scope = member.role === 'secretariat' ? 'Toutes les filières de l’université'
      : (member.role === 'teacher' ? (member.scopes.join(' · ') || 'Aucune matière attribuée') : 'Accès à l’établissement');
    return `<article class="person-card"><div class="person-card-heading"><div><strong>${escapeHtml(member.full_name)}</strong><span>${escapeHtml(member.email)}</span></div><span class="person-status active">${escapeHtml(roleNames[member.role] || member.role)}</span></div><p>${escapeHtml(scope)}</p></article>`;
  }).join('') : '<div class="catalog-empty"><strong>Aucun membre du personnel</strong>Créez une invitation pour accorder le premier accès.</div>';
}

function renderInvitations(invitations) {
  const container = document.querySelector('#staff-invitations');
  container.innerHTML = invitations.length ? invitations.map((invitation) => {
    const scope = invitation.role === 'secretariat' ? 'Toutes les filières de l’université' : (invitation.role === 'teacher' ? `${invitation.course_count} matière${Number(invitation.course_count) > 1 ? 's' : ''} attribuée${Number(invitation.course_count) > 1 ? 's' : ''}` : 'Accès à l’établissement');
    return `<article class="person-card"><div class="person-card-heading"><div><strong>${escapeHtml(invitation.invited_email)}</strong><span>${escapeHtml(roleNames[invitation.role] || invitation.role)}</span></div></div><p>${escapeHtml(scope)}</p><div class="invitation-card-footer"><small>Expire le ${escapeHtml(invitation.expires_at)}</small><button type="button" class="person-reject" data-revoke-invitation="${escapeHtml(invitation.id)}">Annuler</button></div></article>`;
  }).join('') : '<div class="catalog-empty"><strong>Aucune invitation en attente</strong>Les codes créés apparaîtront ici.</div>';
}

const claimStatusLabels = {
  submitted: 'Nouvelle', under_review: 'En cours d’examen', waiting_for_student: 'En attente de l’étudiant',
  waiting_for_staff: 'En attente du professeur', decided: 'Décision rendue', closed: 'Clôturée', rejected: 'Rejetée',
};
let claimsData = [];

function claimDate(value) {
  if (!value) return '—';
  const date = new Date(String(value).replace(' ', 'T'));
  return Number.isNaN(date.valueOf()) ? '—' : new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

function renderClaimHistory(claim) {
  const comments = (claim.staff_notes || []).map((item) => {
    const assignment = item.body.startsWith('Réclamation transmise au professeur');
    const label = assignment ? 'Affectation au professeur'
      : (item.author_role === 'teacher' ? 'Retour interne du professeur'
        : (Number(item.visible_to_student) ? 'Message envoyé à l’étudiant' : 'Note interne'));
    return { created_at: item.created_at, actor_name: item.author_name, label, body: item.body };
  });
  const history = (claim.status_history || []).map((item) => ({
    created_at: item.created_at,
    actor_name: item.actor_name || 'Système',
    label: `Statut : ${claimStatusLabels[item.new_status] || item.new_status}`,
    body: item.note && !comments.some((comment) => comment.body === item.note) ? item.note : '',
  }));
  const events = [...history, ...comments].sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
  if (!events.length) return '<p class="claim-history-empty">Aucun événement enregistré pour le moment.</p>';
  return `<ol class="claim-history-list">${events.map((event) => `<li class="claim-history-event"><span class="claim-history-dot" aria-hidden="true"></span><div><div class="claim-history-heading"><strong>${escapeHtml(event.label)}</strong><small>${escapeHtml(event.actor_name || 'Utilisateur')} · ${escapeHtml(claimDate(event.created_at))}</small></div>${event.body ? `<p>${escapeHtml(event.body)}</p>` : ''}</div></li>`).join('')}</ol>`;
}

async function loadClaims() {
  const response = await fetch(`./api/university-claims.php?institution_id=${encodeURIComponent(selectedInstitutionId)}`, { cache: 'no-store' });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(data.message || 'Impossible de charger les réclamations.');
  claimsData = Array.isArray(data.claims) ? data.claims : [];
  const statusFilter = document.querySelector('#claim-status-filter');
  statusFilter.replaceChildren(new Option('Tous les statuts', 'all'));
  for (const [value, label] of Object.entries(claimStatusLabels)) statusFilter.add(new Option(label, value));
  const programFilter = document.querySelector('#claim-program-filter');
  programFilter.replaceChildren(new Option('Toutes les filières', 'all'));
  for (const name of [...new Set(claimsData.map((claim) => claim.program_name))].sort((a, b) => a.localeCompare(b, 'fr'))) {
    programFilter.add(new Option(name, name));
  }
  const yearFilter = document.querySelector('#claim-year-filter');
  yearFilter.replaceChildren(new Option('Toutes les années', 'all'));
  for (const name of [...new Set(claimsData.map((claim) => claim.academic_year))].sort((a, b) => b.localeCompare(a, 'fr'))) {
    yearFilter.add(new Option(name, name));
  }
  const activeCount = claimsData.filter((claim) => ['submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff'].includes(claim.status)).length;
  document.querySelector('#stat-claims').textContent = activeCount;
  document.querySelector('#sidebar-claim-count').textContent = activeCount;
  renderClaims();
}

function renderClaims() {
  const query = document.querySelector('#claim-search').value.trim().toLocaleLowerCase('fr');
  const status = document.querySelector('#claim-status-filter').value;
  const program = document.querySelector('#claim-program-filter').value;
  const year = document.querySelector('#claim-year-filter').value;
  const filtered = claimsData.filter((claim) => {
    const searchable = [claim.student_name, claim.student_number, claim.program_name, claim.year_level,
      claim.subject_name, claim.subject_code, claim.assessment_name, claim.claim_subject, claim.reason].join(' ').toLocaleLowerCase('fr');
    return (!query || searchable.includes(query)) && (status === 'all' || claim.status === status)
      && (program === 'all' || claim.program_name === program) && (year === 'all' || claim.academic_year === year);
  });
  document.querySelector('#claims-count').textContent = `${filtered.length} réclamation${filtered.length > 1 ? 's' : ''}${filtered.length !== claimsData.length ? ` sur ${claimsData.length}` : ''}`;
  const container = document.querySelector('#claims-list');
  if (!filtered.length) {
    container.innerHTML = claimsData.length
      ? '<div class="catalog-empty"><strong>Aucune demande correspondante</strong>Modifiez les filtres ou la recherche.</div>'
      : '<div class="catalog-empty"><strong>Aucune réclamation reçue</strong>Les demandes des étudiants apparaîtront ici.</div>';
    return;
  }
  container.innerHTML = filtered.map((claim) => {
    const nextStatus = claim.status === 'submitted' ? 'under_review' : claim.status;
    const grade = claim.claim_type === 'bulletin' ? 'Bulletin concerné'
      : (claim.grade_value === null ? (claim.claim_subject || 'Évaluation renseignée par l’étudiant') : `${Number(claim.grade_value).toLocaleString('fr-FR')} / ${Number(claim.grade_max).toLocaleString('fr-FR')}`);
    const typeLabel = { exam: 'Examen', assignment: 'Devoir', bulletin: 'Bulletin' }[claim.claim_type] || 'Réclamation';
    const isTerminal = ['decided', 'rejected'].includes(nextStatus);
    const hasTeacherReply = (claim.staff_notes || []).some((item) => item.author_role === 'teacher');
    const existingNote = claim.decision || '';
    const availableTeachers = claim.available_teachers || [];
    const routing = availableTeachers.length
      ? `<form class="claim-update-form claim-routing-form" data-assign-teacher data-claim-id="${escapeHtml(claim.id)}"><label>Transmettre au professeur<select name="teacher_membership_id" required><option value="">Choisir le professeur</option>${availableTeachers.map((teacher) => `<option value="${escapeHtml(teacher.membership_id)}" ${teacher.membership_id === claim.assigned_to_membership_id ? 'selected' : ''}>${escapeHtml(teacher.full_name)}${teacher.membership_id === claim.assigned_to_membership_id ? ' · en charge' : ''}</option>`).join('')}</select></label><button class="button button-primary" type="submit">${claim.assigned_teacher ? 'Transmettre ou réattribuer' : 'Transmettre au professeur'} <span aria-hidden="true">→</span></button></form>`
      : '<p class="teacher-review-hint">Aucun professeur actif n’est attribué à cette matière.</p>';
    const decisionAlreadyInNotes = (claim.staff_notes || []).some((item) => Number(item.visible_to_student) && item.body === claim.decision);
    const claimLabel = claim.claim_type === 'bulletin' ? `Bulletin · ${claim.subject_name}`
      : `${typeLabel} · ${claim.subject_name} · ${claim.assessment_name || claim.claim_subject || ''}`;
    return `<details class="claim-card"><summary class="claim-summary"><span class="claim-summary-main"><strong>${escapeHtml(claim.student_name)}</strong><small>${escapeHtml(claimLabel)}</small></span><span class="claim-summary-meta"><span class="claim-status status-${escapeHtml(claim.status)}">${escapeHtml(claimStatusLabels[claim.status] || claim.status)}</span><small>${escapeHtml(claimDate(claim.submitted_at))}</small></span></summary>
      <div class="claim-body"><div class="claim-context"><span><small>Étudiant</small><strong>${escapeHtml(claim.student_number)} · ${escapeHtml(claim.program_name)} · ${escapeHtml(claim.year_level)}</strong></span><span><small>Élément concerné</small><strong>${escapeHtml(grade)}${claim.semester ? ` · S${escapeHtml(claim.semester)}` : ''} · ${escapeHtml(claim.academic_year)}</strong></span><span><small>Montant simulé</small><strong>${Number(claim.payment_amount || 0).toLocaleString('fr-FR')} FCFA</strong></span></div>
      <div class="claim-reason"><small>Motif de l’étudiant</small><p>${escapeHtml(claim.reason)}</p></div>
      ${claim.assigned_teacher ? `<p class="teacher-review-hint">${claim.status === 'waiting_for_staff' ? `En attente du retour de ${escapeHtml(claim.assigned_teacher)}.` : `Avis reçu de ${escapeHtml(claim.assigned_teacher)}.`}</p>` : ''}
      ${claim.decision && !decisionAlreadyInNotes ? `<div class="claim-decision"><small>Dernier message transmis</small><p>${escapeHtml(claim.decision)}</p></div>` : ''}
      <section class="claim-history" aria-label="Historique complet du dossier"><div class="claim-history-title"><strong>Historique complet du dossier</strong><small>Visible uniquement par l’administration de l’établissement</small></div>${renderClaimHistory(claim)}</section>
      ${routing}
      <form class="claim-update-form" data-claim-form data-claim-id="${escapeHtml(claim.id)}"><label>Mettre le dossier à jour<select name="status" required>${Object.entries(claimStatusLabels).filter(([value]) => value !== 'submitted').map(([value, label]) => `<option value="${value}" ${value === nextStatus ? 'selected' : ''} ${value === 'waiting_for_staff' && !claim.assigned_to_membership_id && claim.status !== value ? 'disabled' : ''} ${['decided', 'rejected'].includes(value) && !hasTeacherReply && claim.status !== value ? 'disabled' : ''}>${label}</option>`).join('')}</select></label><label>Message pour l’étudiant<textarea name="note" maxlength="4000" ${isTerminal ? 'required minlength="10"' : ''} placeholder="${isTerminal ? 'Expliquez la décision (10 caractères minimum).' : 'Ajoutez une précision utile à l’étudiant (facultatif).'}">${escapeHtml(existingNote)}</textarea></label><button class="button button-primary" type="submit">Enregistrer le suivi <span aria-hidden="true">→</span></button></form></div></details>`;
  }).join('');
}

for (const selector of ['#claim-search', '#claim-status-filter', '#claim-program-filter', '#claim-year-filter']) {
  document.querySelector(selector).addEventListener(selector === '#claim-search' ? 'input' : 'change', renderClaims);
}

document.querySelector('#claims-list').addEventListener('change', (event) => {
  const select = event.target.closest('select[name="status"]');
  if (!select) return;
  const note = select.closest('form').querySelector('textarea[name="note"]');
  const isTerminal = ['decided', 'rejected'].includes(select.value);
  note.required = isTerminal;
  note.minLength = isTerminal ? 10 : 0;
  note.placeholder = isTerminal ? 'Expliquez la décision (10 caractères minimum).' : 'Ajoutez une précision utile à l’étudiant (facultatif).';
});

document.querySelector('#claims-list').addEventListener('submit', async (event) => {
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
      payload.institution_id = selectedInstitutionId;
      const response = await fetch('./api/university-claim-action.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'La réclamation n’a pas pu être transmise.');
      notify(result.message);
      await loadClaims();
    } catch (error) {
      notify(error.message, 'error');
      button.disabled = false;
      button.innerHTML = 'Transmettre au professeur <span aria-hidden="true">→</span>';
    }
    return;
  }
  const form = event.target.closest('[data-claim-form]');
  if (!form) return;
  event.preventDefault();
  if (!form.reportValidity()) return;
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  button.textContent = 'Enregistrement…';
  try {
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.claim_id = form.dataset.claimId;
    payload.institution_id = selectedInstitutionId;
    const response = await fetch('./api/university-claim-action.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'La mise à jour a échoué.');
    notify(result.message);
    await loadClaims();
  } catch (error) {
    notify(error.message, 'error');
    button.disabled = false;
    button.innerHTML = 'Enregistrer le suivi <span aria-hidden="true">→</span>';
  }
});

const inviteRole = document.querySelector('#invite-role');
function updateInviteFields() {
  const role = inviteRole.value;
  const courseField = document.querySelector('#invite-course-field');
  courseField.hidden = role !== 'teacher';
  document.querySelector('#invite-course').required = role === 'teacher';
}
inviteRole.addEventListener('change', updateInviteFields);

document.querySelector('#staff-invite-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const payload = Object.fromEntries(new FormData(form).entries());
  payload.action = 'create_invitation';
  payload.institution_id = selectedInstitutionId;
  const selectedRole = inviteRole.value;
  const courseSelect = document.querySelector('#invite-course');
  const selectedCourseIds = Array.from(courseSelect.selectedOptions, (option) => option.value).filter(Boolean);
  payload.program_curriculum_ids = selectedCourseIds;
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  button.textContent = 'Création…';
  try {
    const response = await fetch('./api/university-people-action.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'L’invitation n’a pas pu être créée.');
    document.querySelector('#invitation-message').textContent = result.message;
    document.querySelector('#invitation-code').textContent = result.invitation_code;
    document.querySelector('#invitation-result').hidden = false;
    document.querySelector('#invite-email').value = '';
    inviteRole.value = selectedRole;
    updateInviteFields();
    notify('Code créé. Copiez-le, puis saisissez l’adresse suivante pour continuer sans recharger la page.');
    try {
      await loadPeople();
    } catch (error) {
      notify(`Le code est créé, mais la liste des invitations n’a pas pu être actualisée : ${error.message}`, 'error');
    }
    inviteRole.value = selectedRole;
    updateInviteFields();
    selectedCourseIds.forEach((courseId) => { const option = Array.from(courseSelect.options).find((item) => item.value === courseId); if (option) option.selected = true; });
  } catch (error) {
    notify(error.message, 'error');
  } finally {
    button.disabled = false;
    button.innerHTML = 'Créer l’invitation <span aria-hidden="true">→</span>';
  }
});

document.querySelector('#teacher-assignment-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const selectedCourses = Array.from(document.querySelector('#assignment-courses').selectedOptions, (option) => option.value).filter(Boolean);
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  button.textContent = 'Enregistrement…';
  try {
    const response = await fetch('./api/university-people-action.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ action: 'assign_teacher_courses', institution_id: selectedInstitutionId, membership_id: document.querySelector('#assignment-teacher').value, program_curriculum_ids: selectedCourses }),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'Les attributions n’ont pas pu être enregistrées.');
    await loadPeople();
    form.reset();
    notify(result.message);
  } catch (error) {
    notify(error.message, 'error');
  } finally {
    button.disabled = false;
    button.innerHTML = 'Enregistrer les attributions <span aria-hidden="true">→</span>';
  }
});

document.querySelector('#copy-invitation-code').addEventListener('click', async () => {
  const code = document.querySelector('#invitation-code').textContent;
  try {
    await navigator.clipboard.writeText(code);
    notify('Le code d’invitation a été copié.');
  } catch {
    notify('La copie automatique a échoué. Sélectionnez et copiez le code affiché.', 'error');
  }
});

document.querySelector('#pending-students').addEventListener('click', async (event) => {
  const button = event.target.closest('[data-student-action]');
  if (!button) return;
  button.disabled = true;
  try {
    const response = await fetch('./api/university-people-action.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({
        action: button.dataset.studentAction, membership_id: button.dataset.membership,
        institution_id: selectedInstitutionId,
      }),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'La demande n’a pas pu être modifiée.');
    notify(result.message);
    await loadPeople();
  } catch (error) {
    notify(error.message, 'error');
  } finally {
    button.disabled = false;
  }
});

document.querySelector('#staff-invitations').addEventListener('click', async (event) => {
  const button = event.target.closest('[data-revoke-invitation]');
  if (!button) return;
  button.disabled = true;
  try {
    const response = await fetch('./api/university-people-action.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ action: 'revoke_invitation', invitation_id: button.dataset.revokeInvitation, institution_id: selectedInstitutionId }),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'L’invitation n’a pas pu être annulée.');
    notify(result.message);
    await loadPeople();
  } catch (error) {
    notify(error.message, 'error');
  } finally {
    button.disabled = false;
  }
});

for (const form of document.querySelectorAll('.university-form')) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const submit = form.querySelector('[type="submit"]');
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.action = form.dataset.action;
    payload.institution_id = selectedInstitutionId;
    submit.disabled = true;
    submit.textContent = 'Enregistrement…';
    try {
      const response = await fetch('./api/university-save.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'L’enregistrement a échoué.');
      form.reset();
      notify(result.message);
      await loadUniversitySpace();
    } catch (error) {
      notify(error.message, 'error');
    } finally {
      const labels = {
        academic_year: 'Ajouter l’année',
        program_year: 'Créer la filière',
        subject: 'Ajouter la matière',
      };
      submit.innerHTML = `${labels[form.dataset.action]} <span aria-hidden="true">→</span>`;
      if (form.dataset.action === 'academic_year') submit.disabled = false;
      if (form.dataset.action === 'program_year') submit.disabled = academicYearSelect.options.length <= 1;
      if (form.dataset.action === 'subject') submit.disabled = programYearSelect.options.length <= 1;
    }
  });
}

document.querySelector('#logout-button').addEventListener('click', async () => {
  try { await fetch('./api/logout.php', { method: 'POST' }); } finally { window.location.replace('index.html'); }
});

loadUniversitySpace();
