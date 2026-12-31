/**
 * Wishlist hearts on product cards and the product page, and the remove buttons on the wishlist page.
 * Buttons: [data-wishlist-toggle data-product-id="..."] and [data-wishlist-remove data-url="..."].
 */
(function () {
    'use strict';

    const config = window.wishlistConfig || {};
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const toast = (text, isError) => {
        let el = document.getElementById('wishlist-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'wishlist-toast';
            el.setAttribute('role', 'status');
            el.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);z-index:9999;padding:10px 18px;border-radius:6px;color:#fff;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,.15);transition:opacity .3s;';
            document.body.appendChild(el);
        }
        el.textContent = text;
        el.style.background = isError ? '#dc2626' : '#075985';
        el.style.opacity = '1';
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => { el.style.opacity = '0'; }, 2200);
    };

    const updateCount = (count) => {
        document.querySelectorAll('[data-wishlist-count]').forEach((el) => {
            el.textContent = count;
            el.classList.toggle('hidden', Number(count) === 0);
        });
    };

    const setHeart = (productId, saved) => {
        document.querySelectorAll(`[data-wishlist-toggle][data-product-id="${productId}"]`).forEach((btn) => {
            btn.setAttribute('aria-pressed', saved ? 'true' : 'false');
            btn.setAttribute('title', saved ? 'Remove from wishlist' : 'Add to wishlist');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-solid', saved);
                icon.classList.toggle('fa-regular', !saved);
                icon.style.color = saved ? '#dc2626' : '';
            }
        });
    };

    const send = async (url, method, body) => {
        const response = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : null,
        });

        if (response.status === 401 || response.status === 419) {
            window.location.href = config.loginUrl || '/login';
            return null;
        }

        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.status === false) {
            throw new Error(data.message || 'Something went wrong. Please try again.');
        }
        return data;
    };

    document.addEventListener('click', async (event) => {
        const toggleBtn = event.target.closest('[data-wishlist-toggle]');
        const removeBtn = event.target.closest('[data-wishlist-remove]');
        if (!toggleBtn && !removeBtn) return;

        event.preventDefault();
        const btn = toggleBtn || removeBtn;
        if (btn.disabled) return;
        btn.disabled = true;

        try {
            if (toggleBtn) {
                const data = await send(config.toggleUrl, 'POST', { product_id: Number(toggleBtn.dataset.productId) });
                if (!data) return;
                setHeart(toggleBtn.dataset.productId, data.in_wishlist);
                updateCount(data.count);
                toast(data.message, false);
            } else {
                const data = await send(removeBtn.dataset.url, 'DELETE');
                if (!data) return;
                removeBtn.closest('[data-wishlist-item]')?.remove();
                updateCount(data.count);
                toast(data.message, false);
                if (!document.querySelector('[data-wishlist-item]')) {
                    document.getElementById('wishlist-grid')?.remove();
                    document.getElementById('wishlist-empty')?.classList.remove('hidden');
                }
            }
        } catch (error) {
            toast(error.message, true);
        } finally {
            btn.disabled = false;
        }
    });
})();
