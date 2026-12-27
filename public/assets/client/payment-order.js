document.addEventListener('DOMContentLoaded', function () {
    const paymentInputs = document.querySelectorAll('.payment-choice-input');
    const updatePaymentChoice = function () {
        paymentInputs.forEach(function (input) {
            const choice = input.closest('.payment-choice');
            const details = choice && choice.querySelector('[data-payment-details]');
            const selected = input.checked;
            if (choice) {
                choice.classList.toggle('is-selected', selected);
            }
            if (details) {
                details.hidden = !selected;
            }
        });
    };
    paymentInputs.forEach(function (input) {
        input.addEventListener('change', updatePaymentChoice);
    });
    updatePaymentChoice();

    document.querySelectorAll('[data-copy-value]').forEach(function (button) {
        button.addEventListener('click', async function () {
            const originalLabel = button.dataset.originalLabel || button.textContent;
            button.dataset.originalLabel = originalLabel;
            try {
                if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
                    throw new Error('Clipboard API is unavailable.');
                }
                await navigator.clipboard.writeText(button.dataset.copyValue || '');
                button.textContent = 'Đã chép';
            } catch (error) {
                console.error('Unable to copy QR payment information.', error);
                button.textContent = 'Không thể chép';
            }

            window.clearTimeout(Number(button.dataset.copyTimer));
            button.dataset.copyTimer = String(window.setTimeout(function () {
                button.textContent = originalLabel;
            }, 2000));
        });
    });

    const lightbox = document.querySelector('[data-qr-lightbox]');
    document.querySelectorAll('[data-qr-zoom]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (lightbox && typeof lightbox.showModal === 'function') {
                lightbox.showModal();
            }
        });
    });
    if (lightbox) {
        const closeButton = lightbox.querySelector('[data-qr-close]');
        if (closeButton) {
            closeButton.addEventListener('click', function () {
                lightbox.close();
            });
        }
        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox) {
                lightbox.close();
            }
        });
    }
});
