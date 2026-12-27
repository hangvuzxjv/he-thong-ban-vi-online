(function () {
    const form = document.getElementById('inventory-import-form');
    const lines = document.getElementById('inventory-import-lines');
    const template = document.getElementById('inventory-import-line-template');
    const addButton = document.getElementById('add-inventory-line');
    if (!form || !lines || !template || !addButton) {
        return;
    }

    const searchUrl = form.dataset.searchUrl;
    const variantsUrl = form.dataset.variantsUrl;

    async function loadVariants(line, productId) {
        const select = line.querySelector('[data-variant-select]');
        select.replaceChildren(new Option('Đang tải màu...', ''));
        select.disabled = true;
        const url = variantsUrl.replace('{id}', encodeURIComponent(productId));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error('Không thể tải màu sắc của sản phẩm.');
        }
        const variants = await response.json();
        select.replaceChildren(new Option('Chọn màu', ''));
        variants.forEach(function (variant) {
            select.add(new Option(
                `${variant.color_name} (hiện có ${variant.stock_quantity})`,
                variant.id
            ));
        });
        select.disabled = variants.length === 0;
        if (variants.length === 0) {
            select.replaceChildren(new Option('Sản phẩm chưa có màu sắc', ''));
        }
    }

    async function searchProducts(line, query) {
        const results = line.querySelector('[data-product-suggestions]');
        results.replaceChildren();
        if (query.trim().length < 2) {
            return;
        }
        const url = new URL(searchUrl, window.location.href);
        url.searchParams.set('q', query.trim());
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error('Không thể tìm sản phẩm. Vui lòng thử lại.');
        }
        const products = await response.json();
        products.forEach(function (product) {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'inventory-product-suggestion';
            option.setAttribute('role', 'option');
            option.textContent = product.name;
            option.addEventListener('click', async function () {
                line.querySelector('[data-product-search]').value = product.name;
                line.querySelector('[data-product-id]').value = product.id;
                results.replaceChildren();
                try {
                    await loadVariants(line, product.id);
                } catch (error) {
                    results.textContent = error.message;
                }
            });
            results.appendChild(option);
        });
        if (products.length === 0) {
            results.textContent = 'Không tìm thấy sản phẩm.';
        }
    }

    lines.addEventListener('input', function (event) {
        if (!event.target.matches('[data-product-search]')) {
            return;
        }
        const line = event.target.closest('[data-import-line]');
        line.querySelector('[data-product-id]').value = '';
        line.querySelector('[data-variant-select]').replaceChildren(new Option('Chọn sản phẩm trước', ''));
        line.querySelector('[data-variant-select]').disabled = true;
        searchProducts(line, event.target.value).catch(function (error) {
            line.querySelector('[data-product-suggestions]').textContent = error.message;
        });
    });

    lines.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-line]');
        if (removeButton && lines.querySelectorAll('[data-import-line]').length > 1) {
            removeButton.closest('[data-import-line]').remove();
        }
    });

    addButton.addEventListener('click', function () {
        if (lines.querySelectorAll('[data-import-line]').length >= 50) {
            return;
        }
        lines.appendChild(template.content.cloneNode(true));
    });
})();
