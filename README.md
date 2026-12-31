# AI-Powered E-commerce Store (Laravel 13 + Filament)

A complete online store built with **Laravel 13**, the **Filament 5** admin panel and **OpenAI**.

It started by following the [Stack Developers](https://www.youtube.com/@StackDevelopers) YouTube series
*"Laravel 13 AI Powered E-commerce"* and grew from there. The code here is my own implementation, not the course's
source code, and it adds features the series does not cover (wishlist, chatbot, shipping methods per country, etc.).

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
