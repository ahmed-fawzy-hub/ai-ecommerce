{{-- Sends forms marked data-auth-form over AJAX and shows the messages and field errors. --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-auth-form]').forEach(function (form) {
            const box = form.parentElement.querySelector('[data-form-message]');
            const button = form.querySelector('button[type="submit"]');

            const show = (text, isError) => {
                box.textContent = text;
                box.className = 'mb-6 p-4 rounded border text-sm ' + (isError ? 'border-red-200 bg-red-50 text-red-700' : 'border-green-200 bg-green-50 text-green-700');
            };

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                form.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; el.classList.add('hidden'); });
                box.classList.add('hidden');
                button.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form),
                    });
                    const data = await response.json().catch(() => ({}));

                    if (response.ok && data.status !== false) {
                        show(data.message, false);
                        if (data.redirect) {
                            setTimeout(() => { window.location.href = data.redirect; }, 1200);
                        } else {
                            form.reset();
                        }
                        return;
                    }

                    if (data.errors) {
                        Object.entries(data.errors).forEach(([field, messages]) => {
                            const el = form.querySelector(`[data-error="${field}"]`);
                            if (el) { el.textContent = messages[0]; el.classList.remove('hidden'); }
                        });
                        show(Object.values(data.errors)[0][0], true);
                    } else {
                        show(data.message || 'Too many attempts. Please wait a minute and try again.', true);
                    }
                } catch (error) {
                    show('Network error. Please try again.', true);
                } finally {
                    button.disabled = false;
                }
            });
        });
    });
</script>
