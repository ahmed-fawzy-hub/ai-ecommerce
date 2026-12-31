/**
 * Product listing filters without page reloads.
 *
 * The URL is built from the filter form in a readable form (?brand=apple,samsung&size=m,l&min_price=10)
 * and kept in the address bar, so filtered pages can be shared, bookmarked and reached with Back/Forward.
 * Without JavaScript the form still works as a normal GET form.
 */
(function () {
    'use strict';

    const page = document.getElementById('listing-page');
    if (!page) return;

    let controller = null;

    const form = () => document.getElementById('listing-filters');

    const buildUrl = () => {
        const f = form();
        const url = new URL(f.action, window.location.origin);
        const groups = {};

        f.querySelectorAll('input[data-filter]:checked').forEach((input) => {
            (groups[input.dataset.filter] ||= []).push(input.value);
        });

        const q = f.querySelector('input[name="q"]').value.trim();
        if (q) url.searchParams.set('q', q);

        Object.keys(groups).sort().forEach((group) => url.searchParams.set(group, groups[group].join(',')));

        ['min_price', 'max_price'].forEach((name) => {
            const value = f.querySelector(`input[name="${name}"]`).value.trim();
            if (value !== '') url.searchParams.set(name, value);
        });

        const sort = f.querySelector('input[name="sort"]').value;
        if (sort && sort !== 'latest') url.searchParams.set('sort', sort);

        // Keep "search exact words" when the shopper chose it.
        const current = new URL(window.location.href);
        if (current.searchParams.get('exact') && q === (current.searchParams.get('q') || '')) url.searchParams.set('exact', '1');

        return url.toString();
    };

    const load = async (url, push = true, scroll = false) => {
        if (controller) controller.abort();
        controller = new AbortController();
        page.style.opacity = '0.5';
        page.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();

            page.innerHTML = data.html;
            if (data.title) document.title = data.title.trim();
            if (push) history.pushState({ listing: true }, '', url);
            if (scroll) document.getElementById('listing-results')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (error) {
            if (error.name === 'AbortError') return;
            window.location.href = url; // fall back to a normal page load
        } finally {
            page.style.opacity = '';
            page.removeAttribute('aria-busy');
        }
    };

    // Checkboxes apply at once.
    page.addEventListener('change', (event) => {
        if (event.target.matches('input[data-filter]')) {
            load(buildUrl());
        } else if (event.target.matches('input[data-price-range]')) {
            // A quick range fills the min/max boxes.
            const f = form();
            f.querySelector('input[name="min_price"]').value = event.target.dataset.min;
            f.querySelector('input[name="max_price"]').value = event.target.dataset.max || '';
            load(buildUrl());
        } else if (event.target.id === 'listing-sort') {
            form().querySelector('input[name="sort"]').value = event.target.value;
            load(buildUrl());
        }
    });

    // Search box and price "Apply".
    page.addEventListener('submit', (event) => {
        if (event.target.id !== 'listing-filters') return;
        event.preventDefault();
        load(buildUrl());
    });

    page.addEventListener('click', (event) => {
        // Remove one active filter chip.
        const chip = event.target.closest('[data-remove-filter]');
        if (chip) {
            const group = chip.dataset.removeFilter;
            if (group === 'price') {
                form().querySelectorAll('input[name="min_price"], input[name="max_price"]').forEach((input) => { input.value = ''; });
            } else {
                form().querySelectorAll('input[data-filter]').forEach((input) => {
                    if (input.dataset.filter === group && input.value === chip.dataset.removeValue) input.checked = false;
                });
            }
            load(buildUrl());
            return;
        }

        // Categories, breadcrumbs, "clear filters" and pagination.
        const link = event.target.closest('a[data-ajax-link], #listing-pagination a[href]');
        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && event.button === 0) {
            event.preventDefault();
            load(link.href, true, link.closest('#listing-pagination') !== null);
        }
    });

    window.addEventListener('popstate', () => load(window.location.href, false));
    history.replaceState({ listing: true }, '', window.location.href);
})();
