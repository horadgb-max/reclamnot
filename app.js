const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.site-nav');

menuButton?.addEventListener('click', () => {
  const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
  menuButton.setAttribute('aria-expanded', String(!isOpen));
  menuButton.setAttribute('aria-label', isOpen ? 'Ouvrir le menu' : 'Fermer le menu');
  navigation?.classList.toggle('is-open', !isOpen);
});

navigation?.querySelectorAll('a').forEach((link) => {
  link.addEventListener('click', () => {
    menuButton?.setAttribute('aria-expanded', 'false');
    menuButton?.setAttribute('aria-label', 'Ouvrir le menu');
    navigation.classList.remove('is-open');
  });
});

const databaseStatus = document.querySelector('#database-status');

async function refreshDatabaseStatus() {
  if (!databaseStatus) return;

  const label = databaseStatus.querySelector('span');

  try {
    const response = await fetch('./api/health.php', { cache: 'no-store' });
    const result = await response.json();

    if (!response.ok || result.connected !== true) {
      throw new Error('Database connection unavailable');
    }

    databaseStatus.dataset.state = 'connected';
    if (label) label.textContent = 'Base de données connectée';
  } catch {
    databaseStatus.dataset.state = 'disconnected';
    if (label) label.textContent = 'Base de données indisponible';
  }
}

refreshDatabaseStatus();
