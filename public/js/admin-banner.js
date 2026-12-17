(() => {
    const input = document.querySelector('[data-banner-image-input]');
    const preview = document.querySelector('[data-banner-image-preview]');
    const error = document.querySelector('[data-banner-image-error]');

    if (!input || !preview || !error) {
        return;
    }

    let previewUrl = '';
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxSize = 2 * 1024 * 1024;

    input.addEventListener('change', () => {
        error.textContent = '';
        const file = input.files && input.files[0];
        if (!file) {
            preview.src = preview.dataset.initialSrc || '';
            preview.hidden = !preview.src;
            return;
        }

        if (!allowedTypes.includes(file.type) || file.size > maxSize) {
            error.textContent = 'Chỉ chọn ảnh JPG, PNG hoặc WebP có dung lượng tối đa 2 MB.';
            input.value = '';
            preview.src = preview.dataset.initialSrc || '';
            preview.hidden = !preview.src;
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
    });
})();
