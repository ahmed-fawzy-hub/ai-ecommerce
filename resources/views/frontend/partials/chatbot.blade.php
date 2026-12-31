@php $aiSettings = app(\App\Services\AI\AiSettings::class); @endphp
@if ($aiSettings->get('enabled') && $aiSettings->get('chatbot_enabled'))
{{-- Floating AI shopping assistant. Self-contained styles so it also works on pages without Tailwind. --}}
<div id="chatbot" class="chatbot" data-message-url="{{ route('chatbot.message') }}" data-history-url="{{ route('chatbot.history') }}" data-reset-url="{{ route('chatbot.reset') }}">
    <button type="button" id="chatbot-toggle" class="chatbot-toggle" aria-label="Open shopping assistant" aria-expanded="false" aria-controls="chatbot-panel">
        <i class="fa-solid fa-comment-dots"></i>
    </button>

    <div id="chatbot-panel" class="chatbot-panel" role="dialog" aria-label="Shopping assistant" hidden>
        <div class="chatbot-head">
            <div>
                <strong>Shopping Assistant</strong>
                <span>Ask about products, sizes, shipping or your orders</span>
            </div>
            <div class="chatbot-head-actions">
                <button type="button" id="chatbot-reset" title="New conversation" aria-label="New conversation"><i class="fa-solid fa-rotate-right"></i></button>
                <button type="button" id="chatbot-close" title="Close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>

        <div id="chatbot-messages" class="chatbot-messages" aria-live="polite"></div>

        <div class="chatbot-suggestions" id="chatbot-suggestions">
            <button type="button" data-suggestion="What are your best sellers?">Best sellers</button>
            <button type="button" data-suggestion="How much is shipping?">Shipping</button>
            <button type="button" data-suggestion="Where is my order?">My order</button>
        </div>

        <form id="chatbot-form" class="chatbot-form" autocomplete="off">
            <input type="text" id="chatbot-input" name="message" maxlength="500" placeholder="Type your question..." aria-label="Your message" required>
            <button type="submit" aria-label="Send"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<style>
    .chatbot { position: fixed; right: 20px; bottom: 20px; z-index: 9998; font-family: inherit; font-size: 14px; }
    .chatbot-toggle { width: 58px; height: 58px; border-radius: 50%; border: 0; background: #075985; color: #fff; font-size: 24px; cursor: pointer; box-shadow: 0 6px 20px rgba(7, 89, 133, .4); transition: transform .2s; }
    .chatbot-toggle:hover { transform: scale(1.06); }
    .chatbot-panel { position: absolute; right: 0; bottom: 72px; width: 360px; max-width: calc(100vw - 40px); height: 520px; max-height: calc(100vh - 110px); background: #fff; border-radius: 14px; box-shadow: 0 12px 40px rgba(0,0,0,.2); display: flex; flex-direction: column; overflow: hidden; }
    .chatbot-panel[hidden] { display: none; }
    .chatbot-head { background: #075985; color: #fff; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .chatbot-head strong { display: block; font-size: 15px; }
    .chatbot-head span { display: block; font-size: 11px; opacity: .85; }
    .chatbot-head-actions button { background: none; border: 0; color: #fff; font-size: 16px; cursor: pointer; padding: 4px 6px; }
    .chatbot-messages { flex: 1; overflow-y: auto; padding: 12px; background: #f8fafc; display: flex; flex-direction: column; gap: 8px; }
    .chatbot-msg { max-width: 85%; padding: 8px 12px; border-radius: 12px; line-height: 1.45; white-space: pre-wrap; word-wrap: break-word; }
    .chatbot-msg.user { align-self: flex-end; background: #075985; color: #fff; border-bottom-right-radius: 4px; }
    .chatbot-msg.bot { align-self: flex-start; background: #fff; color: #1f2937; border: 1px solid #e5e7eb; border-bottom-left-radius: 4px; }
    .chatbot-msg.error { border-color: #fecaca; color: #b91c1c; }
    .chatbot-msg[dir="rtl"] { text-align: right; }
    .chatbot-products { align-self: stretch; display: flex; flex-direction: column; gap: 6px; }
    .chatbot-product { display: flex; gap: 10px; align-items: center; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 6px; text-decoration: none; color: #1f2937; }
    .chatbot-product:hover { border-color: #0369a1; }
    .chatbot-product img, .chatbot-product .ph { width: 44px; height: 44px; border-radius: 6px; object-fit: cover; background: #f1f5f9; flex-shrink: 0; }
    .chatbot-product .name { font-weight: 600; font-size: 13px; }
    .chatbot-product .price { color: #0369a1; font-weight: bold; font-size: 13px; }
    .chatbot-product .oos { color: #b91c1c; font-size: 11px; }
    .chatbot-typing { align-self: flex-start; color: #6b7280; font-size: 12px; padding: 4px 8px; }
    .chatbot-suggestions { display: flex; gap: 6px; padding: 8px 12px 0; flex-wrap: wrap; background: #fff; }
    .chatbot-suggestions button { border: 1px solid #bae6fd; background: #f0f9ff; color: #075985; border-radius: 999px; padding: 4px 10px; font-size: 12px; cursor: pointer; }
    .chatbot-form { display: flex; gap: 6px; padding: 10px 12px; background: #fff; border-top: 1px solid #e5e7eb; }
    .chatbot-form input { flex: 1; border: 1px solid #cbd5e1; border-radius: 8px; padding: 9px 10px; font-size: 14px; outline: none; }
    .chatbot-form input:focus { border-color: #0369a1; }
    .chatbot-form button { border: 0; background: #075985; color: #fff; border-radius: 8px; width: 42px; cursor: pointer; }
    .chatbot-form button:disabled { opacity: .5; cursor: default; }
    @media (max-width: 480px) { .chatbot { right: 12px; bottom: 12px; } .chatbot-panel { width: calc(100vw - 24px); height: calc(100vh - 100px); } }
</style>

<script src="{{ asset('js/frontend/chatbot.js') }}"></script>

@endif
