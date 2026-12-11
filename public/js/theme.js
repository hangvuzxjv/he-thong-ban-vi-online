(() => {
    const header = document.querySelector('.site-header');
    if (header) {
        const updateHeaderShadow = () => {
            header.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        updateHeaderShadow();
        window.addEventListener('scroll', updateHeaderShadow, { passive: true });
    }

    document.querySelectorAll('.js-flash-toast').forEach((element) => {
        if (window.bootstrap && window.bootstrap.Toast) {
            window.bootstrap.Toast.getOrCreateInstance(element, {
                autohide: true,
                delay: 5000
            }).show();
        }
    });
})();
