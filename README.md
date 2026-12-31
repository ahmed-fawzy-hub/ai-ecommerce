# ShopAI — AI-Powered E-commerce Store (Laravel 13 + Filament)

A complete online store built with **Laravel 13**, the **Filament 5** admin panel and the **OpenAI API**:
AJAX product filters, guest and customer carts, coupons, tiered shipping, Cash on Delivery and PayPal,
a customer account area, and AI tools for both the admin (product content, SEO, specs) and the shopper
(natural-language search and a shopping assistant). Covered by 183 automated tests.

It started by following the [Stack Developers](https://www.youtube.com/@StackDevelopers) YouTube series
*"Laravel 13 AI Powered E-commerce"* and grew from there. The code here is my own implementation, not the course's
source code, and it adds features the series does not cover (wishlist, chatbot, shipping methods per country, etc.).

![Home page](docs/screenshots/home.png)

<table>
  <tr>
    <td><img src="docs/screenshots/listing.png" alt="Category page with AJAX filters"></td>
    <td><img src="docs/screenshots/product.png" alt="Product page with colours and sizes"></td>
  </tr>
  <tr>
    <td align="center">Category page: subcategory, brand, size, colour and price filters</td>
    <td align="center">Product page: colour variations and stock per size</td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/cart.png" alt="Cart with shipping progress and coupon"></td>
    <td><img src="docs/screenshots/admin-product-ai.png" alt="Admin product form with Generate AI Content"></td>
  </tr>
  <tr>
    <td align="center">Cart: free-shipping progress, coupon and totals</td>
    <td align="center">Admin: one click generates description, SEO and keywords</td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/admin-products.png" alt="Admin products list"></td>
    <td><img src="docs/screenshots/admin-ai-settings.png" alt="AI settings page"></td>
  </tr>
  <tr>
    <td align="center">Admin: products</td>
    <td align="center">Admin: AI settings (model, tone, language, prompts)</td>
  </tr>
</table>

## Highlights

- **Correct money and stock handling:** orders are placed in a database transaction that locks the product
  and variant rows and recalculates prices, coupon and shipping on the server. Stock is deducted exactly once
  per order (COD at placement, PayPal only after a verified server-side capture).
- **AI with safe fallbacks:** every AI feature can be switched off, the shop search falls back to a plain
  search when the AI is unavailable, and the API key never leaves `.env`.
- **Filters that scale:** product counts for subcategories, brands and price ranges come from grouped queries,
  and filter state lives in the URL, so results can be shared and the back button works.
- **Tested:** 183 feature and unit tests; OpenAI, PayPal and mail are faked, so the suite needs no keys.

## Features

### Storefront
- Home page with slider and grid banners, featured, new and best-selling products
- Three-level categories, product listing with **AJAX filters** (brand, size, colour, price and any admin-defined
  attribute such as fabric or fit), readable URLs and back/forward support
- Product page: gallery with zoom, sizes with stock per size, colour variations, key features, specifications,
  FAQ (with FAQPage structured data) and related products
- Cart for guests (session) and customers (database), merged after login
- Coupons: fixed or percentage, minimum order, usage limits, expiry, limited to categories and/or brands
- Checkout with saved addresses, country list, shipping methods with free-shipping thresholds and country rules
- Payments: **Cash on Delivery** and **PayPal** (server-side capture and verification)
- Stock deducted once per order (COD at placement, PayPal after payment)
- My Account: details, password, address book; My Orders with status history, tracking and printable invoices
- Registration, login, forgot/reset password, welcome and order emails
- Wishlist

### AI (OpenAI)
- Generate product content (description, short description, SEO title, description and keywords) in one request
- Category descriptions and SEO, key features, FAQs, and specifications read from the manufacturer's page
- Natural-language search ("nike running shoes under 120") turned into filters, with a plain-search fallback
- Shopping assistant chatbot that answers from real products, shipping options and the customer's orders
- AI settings page in the admin panel: model, temperature, tone, language and editable prompts
  (the API key stays in `.env`)

### Admin panel (Filament)
Products, variants, images, categories, brands, attributes, banners, coupons, users, shipping methods,
orders (status changes, shipments with tracking, shipping email, invoice) and AI settings.

## Tech stack
PHP 8.3+, Laravel 13, Filament 5, MySQL, Tailwind CSS, OpenAI API, PayPal REST API, PHPUnit.

## Getting started

```bash
git clone <this repository>
cd ai-ecommerce
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `ai_ecommerce`, set the `DB_*` values in `.env`, then:

```bash
php artisan migrate --seed
php artisan db:seed --class=DemoCatalogSeeder   # optional: 24 demo products with brands, colours and sizes
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000. The admin panel is at `/admin`.

The seeders create two local test accounts (`admin@example.com` and `user@example.com`, password `password`).
They are skipped in production: register an account on the site, then give it admin access with
`php artisan app:make-admin you@example.com`.

### Optional services (in `.env`)
| Feature | Settings |
|---|---|
| Emails | `MAIL_*` (e.g. a Mailtrap sandbox inbox) |
| AI features | `OPENAI_API_KEY` (needs API credit) |
| PayPal | `PAYPAL_MODE=sandbox`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` |

Never commit your `.env` file.

## Tests

```bash
php artisan test
```

The suite uses an in-memory SQLite database and fakes OpenAI, PayPal and mail, so it needs no keys.

## Deployment
See [DEPLOYMENT.md](DEPLOYMENT.md) (in Arabic) and `.env.production.example`.
