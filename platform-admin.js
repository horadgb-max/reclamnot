const platformAlert = document.querySelector('#platform-alert');
const platformStatus = { submitted: 'Nouvelle', under_review: 'En cours', waiting_for_staff: 'Chez le professeur', waiting_for_student: 'En attente étudiant', decided: 'Décision rendue', closed: 'Clôturée', rejected: 'Rejetée' };
const platformTypes = { exam: 'Examen', assignment: 'Devoir', bulletin: 'Bulletin' };
function platformEscape(value) { return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]); }
function platformMessage(message, error = false) { platformAlert.textContent = message; platformAlert.dataset.kind = error ? 'error' : 'success'; platformAlert.hidden = false; window.scrollTo({ top: 0, behavior: 'smooth' }); }
function platformDate(value) { const date = new Date(String(value ?? '').replace(' ', 'T')); return Number.isNaN(date.valueOf()) ? '—' : new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(date); }
async function loadPlatformAdmin() {
  const response = await fetch('./api/platform-admin-data.php', { cache: 'no-store' });
  const data = await response.json().catch(() => ({}));
  if (response.status === 401) { window.location.replace('auth.php?mode=login'); return; }
  if (!response.ok) throw new Error(data.message || 'Impossible de charger cet espace.');
  const name = data.administrator.name || 'Administrateur';
  document.querySelector('#platform-name').textContent = name;
  document.querySelector('#platform-greeting').textContent = name.split(' ')[0];
  document.querySelector('#platform-avatar').textContent = name.trim().charAt(0).toUpperCase() || 'A';
  document.querySelector('#stat-institutions').textContent = `${data.stats.institutions_active} / ${data.stats.institutions_total}`;
  document.querySelector('#stat-students').textContent = data.stats.students_active;
  document.querySelector('#stat-open-claims').textContent = data.stats.claims_open;
  document.querySelector('#stat-total-claims').textContent = data.stats.claims_total;
  const institutions = data.institutions || [];
  document.querySelector('#platform-institutions').innerHTML = institutions.length ? institutions.map(item => `<tr><td><strong>${platformEscape(item.name)}</strong><small>${platformEscape(item.contact_email || 'Aucun courriel de contact')}</small></td><td>${item.kind === 'public' ? 'Publique' : 'Privée'}</td><td>${item.active_users}</td><td>${item.claims_open} en cours <small>${item.claims_total} au total</small></td><td><span class="platform-state ${Number(item.is_active) ? 'is-active' : 'is-suspended'}">${Number(item.is_active) ? 'Active' : 'Suspendue'}</span></td><td><button class="platform-action" type="button" data-institution-id="${platformEscape(item.id)}" data-active="${Number(item.is_active) ? 'false' : 'true'}">${Number(item.is_active) ? 'Suspendre' : 'Réactiver'}</button></td></tr>`).join('') : '<tr><td colspan="6" class="catalog-empty">Aucune université enregistrée.</td></tr>';
  const claims = data.recent_claims || [];
  document.querySelector('#platform-claims').innerHTML = claims.length ? claims.map(claim => `<tr><td><strong>${platformEscape(claim.student_name)}</strong><small>${platformEscape(claim.subject || '')}</small></td><td>${platformEscape(claim.institution_name)}</td><td>${platformEscape(claim.subject_name || '—')}</td><td>${platformTypes[claim.claim_type] || 'Réclamation'}</td><td><span class="platform-state">${platformStatus[claim.status] || platformEscape(claim.status)}</span></td><td>${platformDate(claim.submitted_at)}</td></tr>`).join('') : '<tr><td colspan="6" class="catalog-empty">Aucune réclamation pour le moment.</td></tr>';
}
document.querySelector('#platform-institutions').addEventListener('click', async event => {
  const button = event.target.closest('[data-institution-id]');
  if (!button) return;
  button.disabled = true;
  try {
    const response = await fetch('./api/platform-admin-action.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ institution_id: button.dataset.institutionId, is_active: button.dataset.active }) });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'La modification a échoué.');
    await loadPlatformAdmin();
    platformMessage(result.message);
  } catch (error) { platformMessage(error.message, true); button.disabled = false; }
});
document.querySelector('#platform-logout').addEventListener('click', async () => { await fetch('./api/logout.php', { method: 'POST' }); window.location.replace('auth.php?mode=login'); });
loadPlatformAdmin().catch(error => platformMessage(error.message, true));
