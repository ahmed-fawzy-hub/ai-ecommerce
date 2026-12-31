/**
 * My Account page: account details and password forms over AJAX, and saved-address actions.
 */
(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = () => csrfMeta?.getAttribute('content') || '';

    const showBox = (box, text, isError) => {
        if (!box) return;
        box.textContent = text;
        box.classList.remove('hidden', 'bg-green-50', 'text-green-700', 'border-green-200', 'bg-red-50', 'text-red-700', 'border-red-200');
        box.classList.add('border', ...(isError ? ['bg-red-50', 'text-red-700', 'border-red-200'] : ['bg-green-50', 'text-green-700', 'border-green-200']));
    };

    const send = async (url, method, body) => {
        const response = await fetch(url, {
            method,
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body,
        });
        const data = await response.json().catch(() => ({}));
        return { ok: response.ok && data.status !== false, status: response.status, data };
    };

    // Forms marked data-ajax-form
    document.querySelectorAll('form[data-ajax-form]').forEach((form) => {
        const box = form.querySelector('[data-form-message]');
        const button = form.querySelector('button[type="submit"]');

        const clearErrors = () => form.querySelectorAll('[data-error]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
            form.querySelector(`[name="${el.dataset.error}"]`)?.classList.remove('border-red-500');
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors();
            box?.classList.add('hidden');
            button.disabled = true;

            try {
                const { ok, status, data } = await send(form.action, 'POST', new FormData(form));

                if (ok) {
                    showBox(box, data.message, false);
                    if (data.csrf_token && csrfMeta) {
                        csrfMeta.setAttribute('content', data.csrf_token);
                        document.querySelectorAll('input[name="_token"]').forEach((el) => { el.value = data.csrf_token; });
                    }
                    if (data.user?.name) {
                        document.querySelectorAll('[data-account-name]').forEach((el) => { el.textContent = data.user.name; });
                    }
                    if (form.hasAttribute('data-reset-on-success')) form.reset();
                    return;
                }

                if (status === 422 && data.errors) {
                    Object.entries(data.errors).forEach(([field, messages]) => {
                        const el = form.querySelector(`[data-error="${field}"]`);
                        if (el) {
                            el.textContent = messages[0];
                            el.classList.remove('hidden');
                        }
                        form.querySelector(`[name="${field}"]`)?.classList.add('border-red-500');
                    });
                    showBox(box, 'Please fix the highlighted fields.', true);
                } else {
                    showBox(box, data.message || 'Something went wrong. Please try again.', true);
                }
            } catch (error) {
                showBox(box, 'Network error. Please try again.', true);
            } finally {
                button.disabled = false;
            }
        });
    });

    // Saved addresses
    const addressBox = document.getElementById('address-message');

    document.addEventListener('click', async (event) => {
        const deleteBtn = event.target.closest('[data-delete-address]');
        const defaultBtn = event.target.closest('[data-make-default]');
        if (!deleteBtn && !defaultBtn) return;

        const card = (deleteBtn || defaultBtn).closest('[data-address-card]');

        if (deleteBtn) {
            if (!confirm('Delete this address?')) return;
            const { ok, data } = await send(deleteBtn.dataset.url, 'DELETE');
            if (!ok) return showBox(addressBox, data.message || 'Could not delete the address.', true);
            const wasDefault = !card.querySelector('[data-default-badge]').classList.contains('hidden');
            card.remove();
            showBox(addressBox, data.message, false);
            if (!document.querySelector('[data-address-card]')) {
                document.getElementById('addresses-empty')?.classList.remove('hidden');
            } else if (wasDefault) {
                window.location.reload(); // another address became the default
            }
            return;
        }

        const { ok, data } = await send(defaultBtn.dataset.url, 'POST');
        if (!ok) return showBox(addressBox, data.message || 'Could not update the address.', true);

        document.querySelectorAll('[data-address-card]').forEach((el) => {
            const isThis = el === card;
            el.querySelector('[data-default-badge]').classList.toggle('hidden', !isThis);
            el.querySelector('[data-make-default]').classList.toggle('hidden', isThis);
        });
        showBox(addressBox, data.message, false);
    });
    // Add / edit address form
    const addressForm = document.getElementById('address-form');

    if (addressForm) {
        const title = document.getElementById('address-form-title');
        const formBox = addressForm.querySelector('[data-form-message]');
        const country = addressForm.querySelector('select[name="country"]');
        let editingId = null;

        const clearAddressErrors = () => addressForm.querySelectorAll('[data-error]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
            addressForm.querySelector(`[name="${el.dataset.error}"]`)?.classList.remove('border-red-500');
        });

        const openForm = (address) => {
            addressForm.reset();
            clearAddressErrors();
            formBox.classList.add('hidden');
            editingId = address ? address.id : null;
            title.textContent = address ? 'Edit address' : 'New address';

            if (address) {
                ['name', 'phone', 'address_line', 'city', 'state', 'postal_code'].forEach((field) => {
                    addressForm.querySelector(`[name="${field}"]`).value = address[field] || '';
                });
                // An old address may have a country that is not in the list: the customer must pick one.
                country.value = [...country.options].some((o) => o.value === address.country) ? address.country : '';
                addressForm.querySelector('[name="is_default"]').checked = !!address.is_default;
            } else {
                country.value = country.dataset.default || '';
            }

            addressForm.classList.remove('hidden');
            addressForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
            addressForm.querySelector('[name="name"]').focus({ preventScroll: true });
        };

        document.getElementById('add-address-btn')?.addEventListener('click', () => openForm(null));
        document.getElementById('cancel-address-btn')?.addEventListener('click', () => addressForm.classList.add('hidden'));
        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-edit-address]');
            if (btn) openForm(JSON.parse(btn.dataset.address));
        });

        addressForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearAddressErrors();
            const button = addressForm.querySelector('button[type="submit"]');
            button.disabled = true;

            const body = new FormData(addressForm);
            let url = addressForm.dataset.storeUrl;
            if (editingId) {
                url = addressForm.dataset.updateUrl.replace('__ID__', editingId);
                body.append('_method', 'PUT');
            }

            try {
                const { ok, status, data } = await send(url, 'POST', body);
                if (ok) {
                    // Show the saved list as the server renders it.
                    window.location.hash = 'addresses';
                    window.location.reload();
                    return;
                }
                if (status === 422 && data.errors) {
                    Object.entries(data.errors).forEach(([field, messages]) => {
                        const el = addressForm.querySelector(`[data-error="${field}"]`);
                        if (el) { el.textContent = messages[0]; el.classList.remove('hidden'); }
                        addressForm.querySelector(`[name="${field}"]`)?.classList.add('border-red-500');
                    });
                    showBox(formBox, 'Please fix the highlighted fields.', true);
                } else {
                    showBox(formBox, data.message || 'Something went wrong. Please try again.', true);
                }
            } catch (error) {
                showBox(formBox, 'Network error. Please try again.', true);
            } finally {
                button.disabled = false;
            }
        });
    }
})();
