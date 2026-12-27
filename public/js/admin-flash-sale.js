(function () {
    'use strict';

    var form = document.querySelector('[data-flash-sale-form]');
    var container = document.querySelector('[data-flash-items]');
    var template = document.querySelector('[data-flash-item-template]');
    if (!form || !container || !template) return;

    var searchUrl = form.getAttribute('data-search-url');
    var searchTimers = new WeakMap();

    function updatePriceDetails(row, currentPrice) {
        var priceInput = row.querySelector('[data-flash-sale-price]');
        var discount = row.querySelector('[data-flash-discount]');
        if (!priceInput || !discount) return;
        var salePrice = Number(priceInput.value);
        discount.textContent = currentPrice > 0 && salePrice > 0
            ? 'Giảm ' + Math.max(0, Math.round((1 - salePrice / currentPrice) * 100)) + '%'
            : '';
    }

    function selectProduct(row, product) {
        row.querySelector('[data-flash-product-search]').value = product.name;
        row.querySelector('[data-flash-product-id]').value = String(product.id);
        row.querySelector('[data-flash-suggestions]').replaceChildren();
        row.dataset.currentPrice = String(product.current_price);
        var priceInput = row.querySelector('[data-flash-sale-price]');
        var quotaInput = row.querySelector('[data-flash-quota]');
        var stock = Number(product.total_stock) || 0;
        if (!priceInput.value) priceInput.value = String(Math.max(1, Math.floor(Number(product.current_price) * 0.8)));
        if (!quotaInput.value && stock > 0) quotaInput.value = String(Math.min(stock, 10));
        quotaInput.max = String(Math.max(1, stock));
        row.querySelector('[data-flash-stock]').textContent = 'Tồn kho: ' + stock;
        updatePriceDetails(row, Number(product.current_price));
    }

    async function search(row, keyword) {
        var suggestions = row.querySelector('[data-flash-suggestions]');
        suggestions.replaceChildren();
        if (keyword.trim().length < 2) return;
        var url = new URL(searchUrl, window.location.href);
        url.searchParams.set('q', keyword.trim());
        var response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Không thể tìm sản phẩm.');
        var products = await response.json();
        products.forEach(function (product) {
            var option = document.createElement('button');
            option.type = 'button';
            option.className = 'list-group-item list-group-item-action';
            option.textContent = product.name + ' · ' + Number(product.current_price).toLocaleString('vi-VN')
                + ' đ · tồn ' + Number(product.total_stock);
            option.addEventListener('click', function () {
                selectProduct(row, product);
            });
            suggestions.appendChild(option);
        });
    }

    function bindRow(row) {
        var input = row.querySelector('[data-flash-product-search]');
        var priceInput = row.querySelector('[data-flash-sale-price]');
        if (row.dataset.currentPrice) {
            updatePriceDetails(row, Number(row.dataset.currentPrice) || 0);
        }
        input.addEventListener('input', function () {
            row.querySelector('[data-flash-product-id]').value = '';
            window.clearTimeout(searchTimers.get(input));
            searchTimers.set(input, window.setTimeout(function () {
                search(row, input.value).catch(function (error) {
                    row.querySelector('[data-flash-suggestions]').textContent = error.message;
                });
            }, 250));
        });
        priceInput.addEventListener('input', function () {
            updatePriceDetails(row, Number(row.dataset.currentPrice) || 0);
        });
        row.querySelector('[data-remove-flash-item]').addEventListener('click', function () {
            if (container.querySelectorAll('[data-flash-item]').length > 1) row.remove();
        });
    }

    container.querySelectorAll('[data-flash-item]').forEach(bindRow);
    form.querySelector('[data-add-flash-item]').addEventListener('click', function () {
        var row = template.content.firstElementChild.cloneNode(true);
        container.appendChild(row);
        bindRow(row);
    });

    form.addEventListener('submit', function (event) {
        var ids = Array.from(container.querySelectorAll('[data-flash-product-id]')).map(function (input) {
            return input.value;
        });
        if (ids.some(function (id) { return id === ''; }) || new Set(ids).size !== ids.length) {
            event.preventDefault();
            window.alert('Hãy chọn sản phẩm hợp lệ và không chọn trùng sản phẩm.');
        }
    });
}());
