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

    if (!window.matchMedia('(hover: hover)').matches) return;

    const galleryStates = new WeakMap();
    const getState = (card) => {
        let state = galleryStates.get(card);
        if (!state) {
            state = {
                images: Array.from(card.querySelectorAll('.product-card-hover-image')),
                thumbnails: Array.from(card.querySelectorAll('.product-card-thumbnail')),
                index: 0,
                desiredIndex: 0,
                timer: null
            };
            galleryStates.set(card, state);
        }
        return state;
    };

    const setImage = (state, index) => {
        const image = state.images[index];
        state.desiredIndex = index;
        image.loading = 'eager';

        const activate = () => {
            if (state.desiredIndex !== index) return;
            state.index = index;
            state.images.forEach((item, itemIndex) => item.classList.toggle('active', itemIndex === index));
            state.thumbnails.forEach((item, itemIndex) => item.classList.toggle('active', itemIndex === index));
        };

        if (image.complete && image.naturalWidth > 0) {
            activate();
        } else {
            image.addEventListener('load', activate, { once: true });
        }
    };

    const loadThumbnails = (state) => {
        state.thumbnails.forEach((thumbnail) => {
            if (!thumbnail.hasAttribute('src')) {
                thumbnail.src = thumbnail.dataset.src || state.images[Number(thumbnail.dataset.index)].src;
            }
        });
    };

    const stopTimer = (state) => {
        if (state.timer !== null) window.clearInterval(state.timer);
        state.timer = null;
    };

    const enterCard = (card) => {
        const state = getState(card);
        if (state.images.length < 2) return;

        card.classList.add('is-gallery-hover');
        state.images.forEach((image) => { image.loading = 'eager'; });
        loadThumbnails(state);
        const nextIndex = 1;
        const preload = new Image();
        preload.src = state.images[nextIndex].src;
        setImage(state, nextIndex);

        if (state.images.length > 2) {
            let index = 2;
            state.timer = window.setInterval(() => {
                const nextImage = state.images[index];
                const nextPreload = new Image();
                nextPreload.src = nextImage.src;
                setImage(state, index);
                index = (index + 1) % state.images.length;
            }, 1200);
        }
    };

    const leaveCard = (card) => {
        const state = getState(card);
        stopTimer(state);
        state.desiredIndex = 0;
        state.index = 0;
        state.images.forEach((image, index) => image.classList.toggle('active', index === 0));
        state.thumbnails.forEach((thumbnail, index) => thumbnail.classList.toggle('active', index === 0));
        card.classList.remove('is-gallery-hover');
    };

    document.addEventListener('mouseover', (event) => {
        const card = event.target.closest('.product-card');
        if (!card) return;

        if (!event.relatedTarget || !card.contains(event.relatedTarget)) {
            enterCard(card);
        }

        const thumbnail = event.target.closest('.product-card-thumbnail');
        if (thumbnail && card.contains(thumbnail) &&
            (!event.relatedTarget || !thumbnail.contains(event.relatedTarget))) {
            const state = getState(card);
            stopTimer(state);
            setImage(state, Number(thumbnail.dataset.index));
        }
    });

    document.addEventListener('mouseout', (event) => {
        const card = event.target.closest('.product-card');
        if (card && (!event.relatedTarget || !card.contains(event.relatedTarget))) {
            leaveCard(card);
        }
    });
})();
