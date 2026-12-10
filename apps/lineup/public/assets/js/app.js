/* =============================================================================
   FILE:    public/assets/js/app.js
   PURPOSE: Dropdown enhancement and AJAX module navigation.
   ============================================================================= */

// [JS-1] Preserve the existing selector dropdown behavior.
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
  form.classList.add('is-js');
  form.addEventListener('change', () => form.submit());
});

// [JS-2] Slide-up module menu and AJAX content replacement.
(() => {
  const content = document.getElementById('module-content');
  const menu = document.getElementById('module-menu');
  const toggle = document.getElementById('module-menu-toggle');
  const close = document.getElementById('module-menu-close');
  const backdrop = document.getElementById('module-menu-backdrop');

  if (!content || !menu || !toggle || !backdrop) return;

  const endpoint = content.dataset.moduleEndpoint;
  const defaultModule = content.dataset.defaultModule || '';
  const appName = content.dataset.appName || document.title;
  let activeRequest = null;

  const setMenuOpen = (open) => {
    document.body.classList.toggle('module-menu-open', open);
    menu.classList.toggle('is-open', open);
    backdrop.classList.toggle('is-visible', open);
    menu.setAttribute('aria-hidden', String(!open));
    menu.inert = !open;
    backdrop.setAttribute('aria-hidden', String(!open));
    toggle.setAttribute('aria-expanded', String(open));
    if (open) {
      const firstLink = menu.querySelector('.module-menu__link');
      firstLink?.focus();
    } else {
      toggle.focus();
    }
  };

  toggle.addEventListener('click', () => {
    setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });
  close?.addEventListener('click', () => setMenuOpen(false));
  backdrop.addEventListener('click', () => setMenuOpen(false));

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      setMenuOpen(false);
    }
  });

  const setActiveLink = (moduleId) => {
    menu.querySelectorAll('.module-menu__link').forEach((link) => {
      const active = link.dataset.moduleId === moduleId;
      link.classList.toggle('is-active', active);
      if (active) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
  };

  const getCurrentItem = () => new URL(window.location.href).searchParams.get('item') || '';

  const loadModule = async (moduleId, options = {}) => {
    if (!moduleId) return;

    // Abort an earlier request if the visitor selects another module quickly.
    if (activeRequest) activeRequest.abort();
    const requestController = new AbortController();
    activeRequest = requestController;

    const params = new URLSearchParams({ module: moduleId });
    const item = getCurrentItem();
    if (item) params.set('item', item);

    content.classList.add('is-loading');
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(`${endpoint}?${params.toString()}`, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal: requestController.signal,
      });

      if (!response.ok) {
        const message = await response.text();
        throw new Error(message || `Unable to load module (${response.status}).`);
      }

      const html = await response.text();
      content.innerHTML = html;
      content.dataset.currentModule = moduleId;
      setActiveLink(moduleId);

      const selectedLink = menu.querySelector(`[data-module-id="${CSS.escape(moduleId)}"]`);
      const moduleTitle = selectedLink?.dataset.moduleTitle || 'Module';
      document.title = `${moduleTitle} | ${appName}`;

      if (options.updateHistory !== false) {
        const url = new URL(window.location.href);
        url.searchParams.set('module', moduleId);
        window.history.pushState({ module: moduleId }, '', url);
      }
    } catch (error) {
      if (error.name !== 'AbortError') {
        content.innerHTML = '<p class="notice notice--error" role="alert">The module could not be loaded. Please try again.</p>';
        console.error('Module load failed:', error);
      }
    } finally {
      // An older, aborted request must not clear the loading state of a newer one.
      if (activeRequest === requestController) {
        activeRequest = null;
        content.classList.remove('is-loading');
        content.setAttribute('aria-busy', 'false');
      }
    }
  };

  menu.addEventListener('click', (event) => {
    const link = event.target.closest('.module-menu__link');
    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    setMenuOpen(false);
    loadModule(link.dataset.moduleId);
  });

  // Browser Back/Forward restores the module represented by the URL.
  window.addEventListener('popstate', () => {
    const url = new URL(window.location.href);
    loadModule(url.searchParams.get('module') || defaultModule, { updateHistory: false });
  });
})();
