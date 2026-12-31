/**
 * Cart page: change quantity, remove an item and clear the cart over AJAX.
 * Routes come from window.cartRoutes, set in resources/views/frontend/cart/index.blade.php.
 */
(function () {
    'use strict';

    const routes = window.cartRoutes || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const formatMoney = (value) => '$' + Number(value || 0).toFixed(2);

    const showMessage = (text, isError = false) => {
        const box = document.getElementById('cart-message');
        if (!box) return;
        box.textContent = text;
        box.classList.remove('hidden', 'bg-green-100', 'text-green-800', 'bg-red-100', 'text-red-800');
        box.classList.add(isError ? 'bg-red-100' : 'bg-green-100', isError ? 'text-red-800' : 'text-green-800');
        clearTimeout(showMessage.timer);
        showMessage.timer = setTimeout(() => box.classList.add('hidden'), 3000);
    };

    const request = async (url, method, body = null) => {
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : null,
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok || data.status === false) {
            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(firstError || data.message || 'Something went wrong. Please try again.');
        }

        return data;
    };

    // Shipping box: free delivery is based on the total after discount, like at checkout.
    const refreshShipping = (amount) => {
        const box = document.getElementById('shipping-box');
        if (!box || Number.isNaN(amount)) return;

        box.querySelectorAll('[data-shipping-method]').forEach((li) => {
            // Same rule as ShippingMethod::costFor(): free over "free over", else the highest tier reached, else the base cost.
            let cost = Number(li.dataset.cost || 0);
            const freeOver = li.dataset.freeOver ? Number(li.dataset.freeOver) : null;
            JSON.parse(li.dataset.tiers || '[]').forEach((tier) => {
                if (amount >= Number(tier.from)) cost = Number(tier.cost);
            });
            const isFree = cost <= 0 || (freeOver !== null && amount >= freeOver);
            const el = li.querySelector('[data-shipping-cost]');
            el.textContent = isFree ? 'Free' : formatMoney(cost);
            el.classList.toggle('text-green-700', isFree);
        });

        const threshold = Number(box.dataset.freeThreshold || 0);
        const text = document.getElementById('free-shipping-text');
        const bar = document.getElementById('free-shipping-bar');
        if (!threshold || !text) return;

        const remaining = Math.max(0, threshold - amount);
        text.className = 'text-sm ' + (remaining > 0 ? 'text-gray-700' : 'text-green-700 font-medium');
        text.innerHTML = '';
        if (remaining > 0) {
            const strong = document.createElement('strong');
            strong.textContent = formatMoney(remaining);
            text.append('Add ', strong, ' more to get free standard delivery.');
        } else {
            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-circle-check';
            text.append(icon, ' Your order qualifies for free standard delivery.');
        }
        if (bar) bar.style.width = Math.min(100, Math.round(amount / threshold * 100)) + '%';
    };

    const refreshTotals = (data) => {
        const count = Number(data.cart_count || 0);
        const subtotal = data.subtotal ?? data.cart_total;
        const total = data.total ?? subtotal;

        document.querySelectorAll('[data-cart-count]').forEach((el) => { el.textContent = count; });
        document.querySelectorAll('[data-cart-subtotal]').forEach((el) => { el.textContent = formatMoney(subtotal); });
        document.querySelectorAll('[data-cart-total]').forEach((el) => { el.textContent = formatMoney(total); });
        document.querySelectorAll('[data-cart-items-label]').forEach((el) => {
            el.textContent = count + ' ' + (count === 1 ? 'item' : 'items');
        });

        if ('coupon' in data) {
            refreshCoupon(data);
        }

        refreshShipping(Number(total));

        if (count === 0 || !document.querySelector('[data-cart-row]')) {
            document.getElementById('cart-content')?.remove();
            document.getElementById('empty-cart')?.classList.remove('hidden');
        }
    };

    const couponFeedback = (text, isError) => {
        const el = document.getElementById('coupon-feedback');
        if (!el) return;
        el.textContent = text || '';
        el.classList.toggle('hidden', !text);
        el.classList.toggle('text-red-600', !!isError);
        el.classList.toggle('text-green-700', !isError);
    };

    const refreshCoupon = (data) => {
        const coupon = data.coupon;
        const discount = Number(data.discount || 0);

        document.getElementById('coupon-form')?.classList.toggle('hidden', !!coupon);
        document.getElementById('coupon-applied')?.classList.toggle('hidden', !coupon);
        document.getElementById('discount-row')?.classList.toggle('hidden', discount <= 0);
        document.querySelectorAll('[data-coupon-code]').forEach((el) => { el.textContent = coupon ? coupon.code : ''; });
        document.querySelectorAll('[data-coupon-label]').forEach((el) => { el.textContent = coupon ? coupon.label : ''; });
        document.querySelectorAll('[data-cart-discount]').forEach((el) => { el.textContent = '-' + formatMoney(discount); });

        if (data.coupon_message) {
            couponFeedback(data.coupon_message, true);
        }
    };

    document.addEventListener('submit', async (event) => {
        if (event.target.id !== 'coupon-form') return;
        event.preventDefault();

        const form = event.target;
        const input = form.querySelector('[name="code"]');
        const button = form.querySelector('button[type="submit"]');
        const code = input.value.trim();

        if (!code) {
            couponFeedback('Please enter a coupon code.', true);
            return;
        }

        button.disabled = true;
        try {
            const data = await request(routes.coupon, 'POST', { code });
            input.value = '';
            refreshTotals(data);
            couponFeedback(data.message, false);
        } catch (error) {
            couponFeedback(error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    const setBusy = (row, busy) => {
        row.querySelectorAll('button').forEach((btn) => { btn.disabled = busy; });
        row.classList.toggle('opacity-50', busy);
    };

    document.addEventListener('click', async (event) => {
        const qtyBtn = event.target.closest('[data-cart-qty-btn]');
        const removeBtn = event.target.closest('[data-cart-remove]');
        const clearBtn = event.target.closest('#clear-cart-btn');

        if (qtyBtn) {
            const row = qtyBtn.closest('[data-cart-row]');
            const input = row.querySelector('[data-cart-qty]');
            const current = parseInt(input.value || '1', 10);
            const next = current + parseInt(qtyBtn.dataset.delta, 10);

            if (next < 1) return;

            setBusy(row, true);
            try {
                const data = await request(routes.update, 'POST', {
                    item_key: row.dataset.itemKey,
                    quantity: next,
                });
                input.value = data.quantity;
                row.querySelector('[data-item-total]').textContent = formatMoney(data.item_total);
                refreshTotals(data);
            } catch (error) {
                showMessage(error.message, true);
            } finally {
                setBusy(row, false);
            }
            return;
        }

        if (removeBtn) {
            const row = removeBtn.closest('[data-cart-row]');
            if (!confirm('Remove this item from your cart?')) return;

            setBusy(row, true);
            try {
                const data = await request(routes.remove + '/' + encodeURIComponent(row.dataset.itemKey), 'DELETE');
                row.remove();
                refreshTotals(data);
                showMessage(data.message);
            } catch (error) {
                setBusy(row, false);
                showMessage(error.message, true);
            }
            return;
        }

        if (event.target.closest('#remove-coupon-btn')) {
            try {
                const data = await request(routes.coupon, 'DELETE');
                refreshTotals(data);
                couponFeedback(data.message, false);
            } catch (error) {
                couponFeedback(error.message, true);
            }
            return;
        }

        if (clearBtn) {
            if (!confirm('Remove all items from your cart?')) return;

            clearBtn.disabled = true;
            try {
                const data = await request(routes.clear, 'DELETE');
                document.querySelectorAll('[data-cart-row]').forEach((row) => row.remove());
                refreshTotals(data);
            } catch (error) {
                clearBtn.disabled = false;
                showMessage(error.message, true);
            }
        }
    });
})();
