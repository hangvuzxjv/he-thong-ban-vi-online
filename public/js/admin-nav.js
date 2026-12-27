(() => {
    document.querySelectorAll('[data-admin-nav-group]').forEach((group) => {
        const toggle = group.querySelector('[data-admin-nav-group-toggle]');
        const panel = group.querySelector('[data-admin-nav-group-panel]');
        const chevron = group.querySelector('[data-admin-nav-chevron]');
        const key = group.dataset.adminNavGroupKey;
        if (!toggle || !panel || !key) {
            return;
        }

        let savedState = null;
        try {
            savedState = window.localStorage.getItem(`admin-nav-group:${key}`);
        } catch (error) {
            savedState = null;
        }

        const applyState = (isOpen) => {
            toggle.setAttribute('aria-expanded', String(isOpen));
            panel.setAttribute('aria-hidden', String(!isOpen));
            panel.toggleAttribute('inert', !isOpen);
            if (chevron) {
                chevron.textContent = isOpen ? '▴' : '▾';
            }
        };
        const initialState = group.dataset.adminNavGroupActive === 'true' || savedState === 'open';
        applyState(initialState);

        toggle.addEventListener('click', () => {
            const isOpen = toggle.getAttribute('aria-expanded') !== 'true';
            applyState(isOpen);
            try {
                window.localStorage.setItem(`admin-nav-group:${key}`, isOpen ? 'open' : 'closed');
            } catch (error) {
                return;
            }
        });
    });
})();
