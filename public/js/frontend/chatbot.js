/**
 * Floating shopping assistant. All text is inserted with textContent, never as HTML.
 */
(function () {
    'use strict';

    const root = document.getElementById('chatbot');
    if (!root) return;

    const panel = document.getElementById('chatbot-panel');
    const toggle = document.getElementById('chatbot-toggle');
    const list = document.getElementById('chatbot-messages');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const sendBtn = form.querySelector('button[type="submit"]');
    const suggestions = document.getElementById('chatbot-suggestions');
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isArabic = (text) => /[؀-ۿ]/.test(text);
    let loaded = false;
    let busy = false;

    const scrollDown = () => { list.scrollTop = list.scrollHeight; };

    const addMessage = (text, who, isError = false) => {
        const el = document.createElement('div');
        el.className = 'chatbot-msg ' + who + (isError ? ' error' : '');
        if (isArabic(text)) el.setAttribute('dir', 'rtl');
        el.textContent = text;
        list.appendChild(el);
        scrollDown();
    };

    const addProducts = (products) => {
        if (!products || !products.length) return;
        const wrap = document.createElement('div');
        wrap.className = 'chatbot-products';

        products.forEach((p) => {
            const a = document.createElement('a');
            a.className = 'chatbot-product';
            a.href = p.url;

            if (p.image) {
                const img = document.createElement('img');
                img.src = p.image;
                img.alt = '';
                img.loading = 'lazy';
                a.appendChild(img);
            } else {
                const ph = document.createElement('span');
                ph.className = 'ph';
                a.appendChild(ph);
            }

            const info = document.createElement('div');
            const name = document.createElement('div');
            name.className = 'name';
            name.textContent = p.name;
            const price = document.createElement('div');
            price.className = 'price';
            price.textContent = p.price;
            info.append(name, price);
            if (!p.in_stock) {
                const oos = document.createElement('div');
                oos.className = 'oos';
                oos.textContent = 'Out of stock';
                info.appendChild(oos);
            }
            a.appendChild(info);
            wrap.appendChild(a);
        });

        list.appendChild(wrap);
        scrollDown();
    };

    const welcome = () => addMessage('Hi! 👋 I can help you find products, check sizes and prices, or answer questions about shipping and your orders. You can write in Arabic or English.', 'bot');

    const request = async (url, method, body) => {
        const response = await fetch(url, {
            method,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : null,
        });
        const data = await response.json().catch(() => ({}));
        if (response.status === 429) throw new Error('You are sending messages too fast. Please wait a moment.');
        if (!response.ok || data.status === false) throw new Error(data.message || 'Sorry, something went wrong. Please try again.');
        return data;
    };

    const loadHistory = async () => {
        if (loaded) return;
        loaded = true;
        try {
            const data = await request(root.dataset.historyUrl, 'GET');
            if (data.messages && data.messages.length) {
                suggestions.hidden = true;
                data.messages.forEach((m) => addMessage(m.content, m.role === 'user' ? 'user' : 'bot'));
            } else {
                welcome();
            }
        } catch (e) {
            welcome();
        }
    };

    const open = (show) => {
        panel.hidden = !show;
        toggle.setAttribute('aria-expanded', show ? 'true' : 'false');
        toggle.innerHTML = show ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-comment-dots"></i>';
        if (show) {
            loadHistory();
            setTimeout(() => input.focus(), 50);
        }
    };

    const send = async (text) => {
        text = text.trim();
        if (!text || busy) return;
        busy = true;
        sendBtn.disabled = true;
        suggestions.hidden = true;
        addMessage(text, 'user');
        input.value = '';

        const typing = document.createElement('div');
        typing.className = 'chatbot-typing';
        typing.textContent = 'Assistant is typing…';
        list.appendChild(typing);
        scrollDown();

        try {
            const data = await request(root.dataset.messageUrl, 'POST', { message: text });
            typing.remove();
            addMessage(data.reply, 'bot');
            addProducts(data.products);
        } catch (error) {
            typing.remove();
            addMessage(error.message, 'bot', true);
        } finally {
            busy = false;
            sendBtn.disabled = false;
            input.focus();
        }
    };

    toggle.addEventListener('click', () => open(panel.hidden));
    document.getElementById('chatbot-close').addEventListener('click', () => open(false));
    document.getElementById('chatbot-reset').addEventListener('click', async () => {
        try { await request(root.dataset.resetUrl, 'DELETE'); } catch (e) { /* start fresh on screen anyway */ }
        list.innerHTML = '';
        suggestions.hidden = false;
        welcome();
    });
    form.addEventListener('submit', (event) => { event.preventDefault(); send(input.value); });
    suggestions.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-suggestion]');
        if (btn) send(btn.dataset.suggestion);
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden) open(false); });
})();
