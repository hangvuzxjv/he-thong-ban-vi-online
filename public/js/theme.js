(() => {
    const loginRequiredModal = document.getElementById('login-required-modal');
    const showLoginRequiredModal = () => {
        if (loginRequiredModal && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(loginRequiredModal).show();
            return true;
        }
        if (loginRequiredModal) {
            const loginUrl = loginRequiredModal.getAttribute('data-login-url');
            if (loginUrl) {
                window.location.assign(loginUrl);
                return true;
            }
        }
        return false;
    };

    document.querySelectorAll('[data-checkout-auth-trigger]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (showLoginRequiredModal()) {
                event.preventDefault();
            }
        });
    });

    const checkoutForm = document.querySelector('form:has([data-order-submit])');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', (event) => {
            const submitButton = checkoutForm.querySelector('[data-order-submit]');
            if (!submitButton || submitButton.disabled) {
                event.preventDefault();
                return;
            }
            submitButton.disabled = true;
            submitButton.textContent = 'Đang xử lý...';
        });
    }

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

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const inputWrap = button.closest('.password-input-wrap');
            const input = inputWrap && inputWrap.querySelector('input');
            const icon = button.querySelector('i');
            if (!input) {
                return;
            }

            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            if (icon) {
                icon.classList.toggle('bi-eye', !showPassword);
                icon.classList.toggle('bi-eye-slash', showPassword);
            }
        });
    });

    document.querySelectorAll('[data-password-strength]').forEach((strength) => {
        const input = document.querySelector('#new-password');
        const label = strength.querySelector('[data-password-strength-label]');
        if (!input || !label) {
            return;
        }

        input.addEventListener('input', () => {
            const password = input.value;
            if (password === '') {
                strength.removeAttribute('data-level');
                label.textContent = 'Gợi ý: kết hợp chữ hoa, chữ thường, số và ký tự đặc biệt.';
                return;
            }

            let score = 0;
            score += password.length >= 6 ? 1 : 0;
            score += password.length >= 10 ? 1 : 0;
            score += /[a-z]/i.test(password) && /[A-Z]/.test(password) ? 1 : 0;
            score += /\d/.test(password) ? 1 : 0;
            score += /[^a-z0-9]/i.test(password) ? 1 : 0;

            const level = score <= 2 ? 'weak' : (score <= 3 ? 'medium' : 'strong');
            const levelLabel = level === 'weak' ? 'Yếu' : (level === 'medium' ? 'Trung bình' : 'Mạnh');
            strength.dataset.level = level;
            label.textContent = `Độ mạnh: ${levelLabel}.`;
        });
    });

    document.querySelectorAll('[data-wishlist-remove]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') {
                return;
            }
            event.preventDefault();
            if (form.dataset.wishlistRemoving === 'true') {
                return;
            }

            const button = form.querySelector('button[type="submit"]');
            const feedback = document.querySelector('[data-wishlist-feedback]');
            const card = form.closest('[data-wishlist-card]');
            form.dataset.wishlistRemoving = 'true';
            if (button) {
                button.disabled = true;
            }

            let removed = false;
            let failureMessage = 'Không thể xóa sản phẩm yêu thích. Vui lòng thử lại.';
            try {
                const response = await window.fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json'
                    }
                });
                const result = await response.json();
                if (!response.ok || !result || result.ok !== true) {
                    if (result && typeof result.message === 'string' && result.message !== '') {
                        failureMessage = result.message;
                    }
                    throw new Error(failureMessage);
                }

                removed = true;
                document.querySelectorAll('[data-wishlist-count]').forEach((element) => {
                    element.textContent = String(Math.max(0, Number(result.wishlist_count) || 0));
                });
                if (feedback) {
                    feedback.textContent = result.message || 'Đã xóa khỏi danh sách yêu thích.';
                    feedback.classList.remove('is-error');
                }
                if (card) {
                    const cardItem = card.querySelector('.wishlist-card-item');
                    if (cardItem) {
                        cardItem.classList.add('is-removing');
                    }
                }

                window.setTimeout(() => {
                    if (card) {
                        card.remove();
                    }
                    if (Number(result.wishlist_count) === 0) {
                        const grid = document.querySelector('[data-wishlist-grid]');
                        const emptyState = document.querySelector('[data-wishlist-empty]');
                        if (grid) {
                            grid.hidden = true;
                        }
                        if (emptyState) {
                            emptyState.hidden = false;
                        }
                    }
                }, 250);
            } catch (error) {
                console.error('Unable to remove product from wishlist.', error);
                if (feedback) {
                    feedback.textContent = failureMessage;
                    feedback.classList.add('is-error');
                }
            } finally {
                if (!removed) {
                    form.dataset.wishlistRemoving = 'false';
                    if (button) {
                        button.disabled = false;
                    }
                }
            }
        });
    });

    const searchForms = document.querySelectorAll('[data-product-search]');
    searchForms.forEach((form) => {
        const input = form.querySelector('input[name="q"]');
        const suggestions = form.querySelector('[data-search-suggestions]');
        if (!input || !suggestions) {
            return;
        }

        let debounceTimer;
        let activeRequest;
        const hideSuggestions = () => {
            suggestions.hidden = true;
            suggestions.replaceChildren();
        };
        const showMessage = (message) => {
            suggestions.replaceChildren();
            const status = document.createElement('div');
            status.className = 'search-suggestion-status';
            status.textContent = message;
            suggestions.append(status);
            suggestions.hidden = false;
        };

        input.addEventListener('input', () => {
            window.clearTimeout(debounceTimer);
            if (activeRequest) {
                activeRequest.abort();
            }

            const keyword = input.value.trim().replace(/\s+/g, ' ');
            if (Array.from(keyword).length < 2) {
                hideSuggestions();
                return;
            }

            debounceTimer = window.setTimeout(async () => {
                activeRequest = new AbortController();
                const url = new URL(form.dataset.suggestionsUrl, window.location.href);
                url.searchParams.set('q', keyword);

                try {
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        signal: activeRequest.signal
                    });
                    if (!response.ok) {
                        throw new Error(`Search suggestions returned HTTP ${response.status}`);
                    }
                    const items = await response.json();
                    if (!Array.isArray(items)) {
                        throw new Error('Search suggestions response must be an array');
                    }

                    suggestions.replaceChildren();
                    if (items.length === 0) {
                        showMessage('Không tìm thấy gợi ý.');
                        return;
                    }

                    items.forEach((item) => {
                        const link = document.createElement('a');
                        link.className = 'search-suggestion-item';
                        link.href = `${form.dataset.baseUrl.replace(/\/$/, '')}/product/detail/${encodeURIComponent(item.id)}`;
                        link.setAttribute('role', 'option');

                        const image = document.createElement('img');
                        image.src = item.image;
                        image.alt = '';
                        image.width = 48;
                        image.height = 48;
                        image.loading = 'lazy';

                        const copy = document.createElement('span');
                        copy.className = 'search-suggestion-copy';
                        const name = document.createElement('span');
                        name.className = 'search-suggestion-name';
                        name.textContent = item.name;
                        const price = document.createElement('span');
                        price.className = 'search-suggestion-price';
                        price.textContent = `${new Intl.NumberFormat('vi-VN').format(Number(item.price) || 0)} đ`;
                        copy.append(name, price);
                        link.append(image, copy);
                        suggestions.append(link);
                    });
                    suggestions.hidden = false;
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }
                    console.error('Unable to load product search suggestions.', error);
                    showMessage('Không thể tải gợi ý tìm kiếm. Vui lòng thử lại.');
                }
            }, 180);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                hideSuggestions();
            }
        });

        document.addEventListener('click', (event) => {
            if (!form.contains(event.target)) {
                hideSuggestions();
            }
        });
    });

    const productCards = document.querySelectorAll('.product-card');
    if (productCards.length > 0) {
        const supportsHover = window.matchMedia('(hover: hover)');
        let keyboardNavigation = false;

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Tab' || event.key.startsWith('Arrow')) {
                keyboardNavigation = true;
            }
        }, true);
        document.addEventListener('pointerdown', () => {
            keyboardNavigation = false;
        }, true);

        productCards.forEach((card) => {
            const media = card.querySelector('.product-card-media');
            const hoverImage = card.querySelector('[data-product-card-hover-image]');
            if (!media || !hoverImage) {
                return;
            }

            let shouldShowImage = false;
            let preloadPromise;
            const preloadHoverImage = () => {
                shouldShowImage = true;
                hoverImage.loading = 'eager';

                if (!preloadPromise) {
                    preloadPromise = new Promise((resolve) => {
                        if (hoverImage.complete) {
                            resolve(hoverImage.naturalWidth > 0);
                            return;
                        }
                        hoverImage.addEventListener('load', () => resolve(hoverImage.naturalWidth > 0), { once: true });
                        hoverImage.addEventListener('error', () => resolve(false), { once: true });
                    }).then((loaded) => {
                        if (!loaded || hoverImage.naturalWidth < 1) {
                            return false;
                        }
                        if (typeof hoverImage.decode === 'function') {
                            return hoverImage.decode().then(() => true, () => false);
                        }
                        return true;
                    }).then((decoded) => {
                        if (!decoded || hoverImage.naturalWidth < 1) {
                            hoverImage.remove();
                            return false;
                        }
                        return true;
                    });
                }

                preloadPromise.then((ready) => {
                    if (ready && shouldShowImage && hoverImage.isConnected) {
                        hoverImage.classList.add('active');
                    }
                });
            };
            const hideHoverImage = () => {
                shouldShowImage = false;
                hoverImage.classList.remove('active');
            };

            if (hoverImage.complete && hoverImage.naturalWidth < 1) {
                hoverImage.remove();
                return;
            }

            if (supportsHover.matches) {
                media.addEventListener('pointerenter', (event) => {
                    if (event.pointerType !== 'touch') {
                        preloadHoverImage();
                    }
                });
                media.addEventListener('pointerleave', hideHoverImage);
            }

            card.addEventListener('focusin', () => {
                if (supportsHover.matches || keyboardNavigation) {
                    preloadHoverImage();
                }
            });
            card.addEventListener('focusout', (event) => {
                if (!(event.relatedTarget instanceof Node) || !card.contains(event.relatedTarget)) {
                    hideHoverImage();
                }
            });
        });
    }

    const cartToast = document.querySelector('[data-cart-toast]');
    let cartToastTimeout;
    const hideCartToast = () => {
        if (!cartToast) {
            return;
        }
        window.clearTimeout(cartToastTimeout);
        cartToast.hidden = true;
        cartToast.classList.remove('is-visible', 'is-error');
    };
    const showCartToast = (message, isError) => {
        if (!cartToast) {
            return;
        }

        window.clearTimeout(cartToastTimeout);
        cartToast.replaceChildren();
        cartToast.classList.toggle('is-error', Boolean(isError));
        const messageElement = document.createElement('p');
        messageElement.className = 'cart-feedback-message';
        messageElement.textContent = message;

        const actions = document.createElement('div');
        actions.className = 'cart-feedback-actions';
        const viewCart = document.createElement('a');
        const cartLink = document.querySelector('[data-cart-link]');
        viewCart.href = cartLink ? cartLink.href : '/cart';
        viewCart.className = 'cart-feedback-view';
        viewCart.textContent = 'Xem giỏ hàng';

        const continueShopping = document.createElement('button');
        continueShopping.type = 'button';
        continueShopping.className = 'cart-feedback-continue';
        continueShopping.textContent = 'Tiếp tục mua sắm';
        continueShopping.addEventListener('click', hideCartToast);

        actions.append(viewCart, continueShopping);
        cartToast.append(messageElement, actions);
        cartToast.hidden = false;
        cartToast.classList.add('is-visible');
        cartToastTimeout = window.setTimeout(hideCartToast, isError ? 6000 : 5000);
    };

    const showCartFormError = (form, message) => {
        const feedback = form.querySelector('[data-cart-feedback]');
        if (feedback) {
            feedback.textContent = message;
            feedback.className = 'product-cart-feedback alert alert-danger';
            feedback.setAttribute('role', 'alert');
            feedback.hidden = false;
        } else {
            showCartToast(message, true);
        }
    };

    const updateCartCount = (count) => {
        const safeCount = Math.max(0, Number(count) || 0);
        document.querySelectorAll('[data-cart-count]').forEach((element) => {
            element.textContent = String(safeCount);
        });

        const cartLink = document.querySelector('[data-cart-link]');
        if (cartLink) {
            cartLink.setAttribute('aria-label', `Giỏ hàng, ${safeCount} sản phẩm`);
            cartLink.classList.remove('is-bouncing');
            void cartLink.offsetWidth;
            cartLink.classList.add('is-bouncing');
            window.setTimeout(() => cartLink.classList.remove('is-bouncing'), 500);
        }
    };

    const animateCartAdd = (form, imageUrl) => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        const cartLink = document.querySelector('[data-cart-link]');
        const detailImage = document.querySelector('[data-pg-main-image]');
        const card = form.closest('.product-card');
        const sourceImage = detailImage || (card && card.querySelector('.product-card-image'));
        if (!cartLink || !sourceImage) {
            return;
        }

        const sourceRect = sourceImage.getBoundingClientRect();
        const targetRect = cartLink.getBoundingClientRect();
        if (sourceRect.width === 0 || sourceRect.height === 0) {
            return;
        }

        const flyer = document.createElement('img');
        flyer.className = 'cart-fly-image';
        flyer.src = imageUrl || sourceImage.currentSrc || sourceImage.src;
        flyer.alt = '';
        flyer.setAttribute('aria-hidden', 'true');
        const size = 52;
        const startX = sourceRect.left + sourceRect.width / 2 - size / 2;
        const startY = sourceRect.top + sourceRect.height / 2 - size / 2;
        flyer.style.left = `${startX}px`;
        flyer.style.top = `${startY}px`;
        document.body.append(flyer);

        const removeFlyer = () => {
            if (flyer.isConnected) {
                flyer.remove();
            }
        };
        const beginFlight = () => {
            window.requestAnimationFrame(() => {
                const endX = targetRect.left + targetRect.width / 2 - (startX + size / 2);
                const endY = targetRect.top + targetRect.height / 2 - (startY + size / 2);
                flyer.style.transition = 'transform 600ms cubic-bezier(0.2, 0.8, 0.2, 1), opacity 600ms ease';
                flyer.style.transform = `translate(${endX}px, ${endY}px) scale(0.18)`;
                flyer.style.opacity = '0.25';
            });
        };
        flyer.addEventListener('load', beginFlight, { once: true });
        flyer.addEventListener('error', removeFlyer, { once: true });
        if (flyer.complete && flyer.naturalWidth > 0) {
            beginFlight();
        }
        window.setTimeout(removeFlyer, 1200);
    };

    if (typeof window.fetch === 'function' && typeof window.FormData === 'function') {
        document.querySelectorAll('form[action]').forEach((form) => {
            let actionUrl;
            try {
                actionUrl = new URL(form.action, window.location.href);
            } catch (error) {
                return;
            }
            if (!actionUrl.pathname.replace(/\/+$/, '').endsWith('/cart/add')) {
                return;
            }

            form.addEventListener('invalid', (event) => {
                if (event.target.name === 'quantity') {
                    const maximum = Number(event.target.max) || 1;
                    showCartFormError(form, `Số lượng phải từ 1 đến ${maximum}.`);
                }
            }, true);

            form.addEventListener('submit', async (event) => {
                const submitter = event.submitter || document.activeElement;
                event.preventDefault();
                if (form.dataset.cartSubmitting === 'true') {
                    return;
                }

                form.dataset.cartSubmitting = 'true';
                form.setAttribute('aria-busy', 'true');
                const formData = new FormData(form);
                if (submitter && submitter.form === form && submitter.name) {
                    formData.append(submitter.name, submitter.value);
                }
                const submitButtons = Array.from(form.elements).filter((element) => (
                    element instanceof HTMLButtonElement && element.type === 'submit'
                ));
                const previousDisabledStates = submitButtons.map((button) => button.disabled);
                submitButtons.forEach((button) => {
                    button.disabled = true;
                });

                try {
                    const response = await window.fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json'
                        }
                    });
                    const result = await response.json();
                    if (!result || typeof result.ok !== 'boolean') {
                        throw new Error('Cart add response has an invalid format.');
                    }
                    if (!response.ok || !result.ok) {
                        showCartFormError(form, result.message || 'Không thể thêm sản phẩm vào giỏ hàng.');
                        return;
                    }

                    const feedback = form.querySelector('[data-cart-feedback]');
                    if (feedback) {
                        feedback.hidden = true;
                        feedback.textContent = '';
                    }
                    updateCartCount(result.cart_count);
                    animateCartAdd(form, result.item_image);
                    if (result.checkout_required) {
                        if (result.requires_login) {
                            showLoginRequiredModal();
                            return;
                        }
                        if (typeof result.checkout_url === 'string' && result.checkout_url.startsWith('/')) {
                            const checkoutUrl = new URL(result.checkout_url, window.location.href);
                            if (checkoutUrl.origin === window.location.origin) {
                                window.location.assign(checkoutUrl.href);
                                return;
                            }
                        }
                        throw new Error('Cart add response has an invalid checkout URL.');
                    }
                    showCartToast(result.message || `Đã thêm ${result.item_name || 'sản phẩm'} vào giỏ hàng.`, false);
                } catch (error) {
                    console.error('Unable to add product to cart.', error);
                    showCartFormError(form, 'Không thể kết nối để thêm sản phẩm. Vui lòng thử lại.');
                } finally {
                    form.dataset.cartSubmitting = 'false';
                    form.removeAttribute('aria-busy');
                    submitButtons.forEach((button, index) => {
                        button.disabled = previousDisabledStates[index];
                    });
                }
            });
        });
    }
})();
