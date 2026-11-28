const setupForm = document.querySelector('#platform-setup-form');
const setupMessage = document.querySelector('#setup-message');
setupForm.addEventListener('submit', async event => {
  event.preventDefault();
  if (!setupForm.reportValidity()) return;
  const button = setupForm.querySelector('[type="submit"]');
  button.disabled = true;
  button.textContent = 'Création…';
  setupMessage.hidden = true;
  try {
    const response = await fetch('./api/platform-admin-setup.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(Object.fromEntries(new FormData(setupForm).entries())) });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'La création a échoué.');
    setupMessage.textContent = result.message;
    setupMessage.dataset.kind = 'success';
    setupMessage.hidden = false;
    setupForm.reset();
    window.setTimeout(() => window.location.assign('auth.php?mode=login'), 1500);
  } catch (error) {
    setupMessage.textContent = error.message;
    setupMessage.dataset.kind = 'error';
    setupMessage.hidden = false;
    button.disabled = false;
    button.innerHTML = 'Créer mon compte <span aria-hidden="true">→</span>';
  }
});
