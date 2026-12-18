# BacklinkPro — Technical overview

This document is the handoff for a developer taking over the project. It covers what the product is, how the pieces fit together, and how to run it locally.

The brand in the app is **BacklinkPro**. The repository folder is `Backlink_management`.

## 1. Purpose

BacklinkPro is a marketplace where customers buy **backlink placements** on publisher websites. A customer picks a service (guest post, niche edit, contextual link, or text link), chooses publisher sites or a package tier, checks out, and pays. Staff then write or place the link, an admin approves the work, and the customer can track the order, invoices, and published backlinks.

The product serves four audiences:

| Audience | What they do | Where they work |
| --- | --- | --- |
| Customer | Browse publishers, buy links, pay, track orders, manage wallet and invoices | Public site and `/customer/*` (React). Mobile app uses the same backend. |
| Admin | Catalogue, customers, staff, coupons, payments, order approval, branding | `/admin/*` (Blade) |
| SEO / staff | Assigned orders, article drafts, publish, status updates | `/seo/*` (Blade) plus `/api/staff/*` |
| Guest | Browse services, packages, niches, and publisher listings before signing in | Public React pages |

The business loop is:

1. Admin maintains websites, niches, services, packages, and coupons.
2. Customer adds placements to a cart and checks out.
3. Stripe (or local demo payment) marks the order paid. Status becomes `awaiting_approval`.
4. Admin approves the paid order. Status becomes `processing`.
5. Admin assigns each line item to SEO staff.
6. Staff write or place the link, submit the article, and publish it.
7. The customer reviews the live backlink. A completed decision can close the order.

## 2. Technology

| Layer | Choice | Notes |
| --- | --- | --- |
| Backend | Laravel 13, PHP 8.3+ (project guideline: PHP 8.4) | `composer.json` requires `laravel/framework` ^13.17 and PHP ^8.3 |
| Database | MySQL | `.env.example` uses database `backlink_management`. Tests use SQLite in memory |
| Public UI | React 19, React Router 7, Tailwind CSS 4, Vite 7 | Lives in `frontend/`. Built files are served from `public/app/` |
| Admin and staff UI | Blade, Tailwind CSS 4, Vite 8 | Repo-root `package.json` and `resources/` |
| Mobile | Expo SDK 58, React Native 0.88, React Navigation 7 | Lives in `mobile/` |
| PDF invoices | dompdf | Customer invoice download |
| Payments | Stripe Checkout | Orders and credit packages redirect to Stripe. Laravel reads the Checkout Session from Stripe before marking a payment successful |
| Login | Email and password, Google OAuth, Firebase Google sign-in | Registration and password reset use emailed codes |
| SEO metrics | DataForSEO | Optional. Used by `publishers:refresh-backlinks` |
| Mail | Laravel mail | Default local mailer is `log`, so messages go to `storage/logs` |
| Tests | PHPUnit 12 | `php artisan test` |
| Style | Laravel Pint | `vendor/bin/pint --dirty --format agent` |

There is no separate public REST API for the storefront. React and the mobile app call the same Laravel routes and send the header `X-Backlink-Spa: 1`. Middleware turns the normal Blade view or redirect into JSON.

## 3. Repository map

```
app/                  Laravel application code
  Console/Commands/   Artisan commands
  Http/Controllers/   Admin, customer, SEO, auth, payments
  Http/Middleware/    Admin gate and React response negotiation
  Mail/ Notifications/
  Models/             Eloquent models
  Services/           Publisher listings, DataForSEO, branding images
  Support/            Cart, coupons, invoices, SPA payload helpers
bootstrap/app.php     Routing and middleware registration
config/               marketplace, services, frontend, backlink page copy
database/migrations/  Schema
database/seeders/     Roles, catalogue, demo users, sample orders
frontend/             React storefront (build output: public/app)
mobile/               Expo app
resources/views/      Blade for admin, SEO, mail, and non-React fallbacks
routes/web.php        Auth, admin, customer account, orders, SEO
routes/marketplace.php  Public catalogue, cart, publish pages
routes/api.php        Stripe webhook, home JSON, staff JSON
routes/console.php    Scheduler (daily discounts:issue)
tests/Feature/        HTTP feature tests
public/               Web root, including built React app under public/app
```

Admin and SEO screens stay on Blade. The public site, cart, checkout, and signed-in customer account are served as the React app when `FRONTEND_SERVE` is true (the default) and `public/app/index.html` exists.

## 4. How another developer gets access

### 4.1 Source code

Clone this repository and work on a branch. Do not commit `.env`, Stripe keys, Google secrets, DataForSEO passwords, or mail credentials. Copy `.env.example` to `.env` on each machine.

### 4.2 Tools to install

- PHP 8.3 or newer, with extensions Laravel needs (`mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- Composer
- Node.js and npm (the React app and the Blade Vite build are separate)
- MySQL. The example env uses host `127.0.0.1`, port **8889**, user `root`, password `root`, database `backlink_management`. Port 8889 is the MAMP default. A normal MySQL install is usually port **3306** with an empty password or your own user. Change `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD` to match the machine.
- For the mobile app: Expo Go or an Android/iOS simulator, and a phone or emulator that can reach the Laravel host

### 4.3 First-time setup

From the repository root:

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Create the MySQL database, then point `.env` at it and migrate:

```powershell
php artisan migrate --force
php artisan db:seed
```

`db:seed` loads roles, a sample catalogue, demo customers, a fulfillment workflow, and coupons. It is for local development. Do not run it against production data.

Build the React storefront. Without this build, public pages fall through to Blade.

```powershell
cd frontend
npm install
npm run build
cd ..
```

Optional Blade asset build (admin and SEO styles and scripts):

```powershell
npm install
npm run build
```

Start the app:

```powershell
php artisan serve
```

Open `http://127.0.0.1:8000`. Health check: `http://127.0.0.1:8000/up`.

While changing React, run `npm run dev` inside `frontend/` only if you are using the Vite dev server. The Laravel process serves the **built** files in `public/app`. After UI changes that should appear in `php artisan serve`, run `npm run build` in `frontend/` again.

### 4.4 Local accounts after seeding

All of these exist only after `php artisan db:seed`. They are demo passwords. Replace them before any shared or production environment.

| Role | Email | Password | Sign-in URL |
| --- | --- | --- | --- |
| Admin | `admin@backlink.test` | `Password123` | `/admin/login` |
| Staff | `maya.chen@example.com` | `Password123` | `/seo/login` |
| Staff | `lucas.meyer@example.com` | `Password123` | `/seo/login` |
| Customer | `noah.williams@example.com` | `Password123` | `/login` |
| Customer | `customer@example.test` | `CustomerDemo123!` | `/login` |

Create another admin without the full seed:

```powershell
php artisan admin:create --name="Your Name" --email="you@example.com" --password="a-long-password"
```

The command also ensures the Admin role and permission catalogue exist.

### 4.5 Day-to-day commands

```powershell
php artisan serve
php artisan test
php artisan test --compact tests/Feature/CustomerPurchaseTest.php
vendor/bin/pint --dirty --format agent
php artisan route:list
php artisan migrate
```

Tests force `FRONTEND_SERVE=false` and an in-memory SQLite database. They do not touch the MySQL database in `.env`. Payment tests fake Stripe Checkout. A signed webhook can confirm the same payment later.

### 4.6 Mobile app

```powershell
cd mobile
npm install
npx expo start
```

The app talks to the Laravel server. Set the base URL before starting Expo:

```powershell
$env:EXPO_PUBLIC_API_URL = "http://127.0.0.1:8000"
npx expo start
```

If `EXPO_PUBLIC_API_URL` is empty, `mobile/src/config.ts` falls back to a hard-coded LAN address. A physical phone cannot use `127.0.0.1` for the computer running Laravel. Use the computer’s LAN IP, and keep the phone on the same network. Android cleartext HTTP is allowed in `mobile/app.json` for this local setup.

The app keeps the Laravel session cookie in Expo Secure Store and sends `X-Backlink-Spa` the same way the website does.

## 5. Runtime configuration

Copy from `.env.example`. Values that matter for this product:

| Variable | Role |
| --- | --- |
| `APP_URL` | Absolute URL generation. Must match how you open the site |
| `DB_*` | MySQL connection. Example port is 8889 |
| `FRONTEND_SERVE` | `true` serves the React document for public and customer GET requests. Tests set this to false |
| `MARKETPLACE_DEMO` | Demo catalogue behaviour |
| `MARKETPLACE_HIDE_URLS` | Hides publisher URLs in the marketplace |
| `MAIL_MAILER` | `log` writes mail to the log. Use `smtp` (or another real mailer) to receive registration and reset codes |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google OAuth. Callback route is `auth.google.callback` (`/login/google/callback`) |
| `STRIPE_SECRET` | Required for Stripe Checkout. The return URL reads the Checkout Session from Stripe before a payment is marked successful |
| `DATAFORSEO_LOGIN`, `DATAFORSEO_PASSWORD` | Paid API for refreshing one publisher’s metrics |
| `FIREBASE_*` | Optional overrides for the Firebase web client used by Google sign-in |

Queues default to `sync`. Cache and sessions default to the filesystem. Nothing extra has to be running for a basic local checkout.

`STRIPE_WEBHOOK_SECRET` is optional for this phase. The signed webhook route remains `POST /api/stripe/webhook` so the same fulfillment can run from Stripe later. Checkout stays unavailable until `STRIPE_SECRET` is set.

## 6. How a page request works

```
Browser GET /publishers
        |
        v
ServeReactFrontend
        |
        +-- public path and public/app/index.html exists
        |       --> return the React HTML shell
        |
        +-- otherwise --> Blade controller as usual

React then fetch() the same URL with header X-Backlink-Spa: 1
        |
        v
NegotiateSpaResponse
        |
        --> controller still renders its Blade view or redirect
        --> middleware converts that into JSON (view name, data, flash, errors, redirect)
        |
        v
React picks a screen from the view name (frontend/src/pages.jsx)
```

POST, PATCH, and DELETE are not replaced by the HTML shell. They hit the Laravel controllers. React submits them as JSON through `frontend/src/api.js` with the CSRF cookie (`XSRF-TOKEN` / `X-XSRF-TOKEN`).

Paths that receive the React document include `/`, `/home`, auth pages, legal pages, and anything under `services`, `packages`, `publishers`, `niches`, `sites`, `tools`, `wishlist`, `cart`, `marketplace`, `publish`, `customer`, and `orders`. Admin (`/admin`) and SEO (`/seo`) stay on Blade. File downloads (invoice PDFs) are excluded.

`config/backlink_services.php` holds the marketing copy and tier tables for the four service landing pages. Change copy there; the Blade template and the React service view both read it.

## 7. Main areas of the backend

### Auth and roles

`User.account_type` is `customer`, `admin`, `staff`, or `seo`. A `role_id` points at `roles`. On create, a missing role is filled from the account type (`Admin`, `Staff`, `SEO`, or `Customer`).

- `isActiveAdmin()` — active user whose role name is `Admin`. The `admin` middleware uses this for `/admin/*`.
- `canAccessSeoPortal()` — Admin, Staff, or SEO.
- `dashboardUrl()` — Staff and SEO go to the SEO dashboard, customers to the customer dashboard, everyone else to the admin dashboard.

Registration asks for an email code (`App\Mail\RegistrationCode`) before the account is active. Password reset can use a code or the classic token link.

### Catalogue

- `Website` — a publisher property (domain, metrics, niches, price).
- `Niche`, `NicheSpecification`, `WebsiteNiche` — topic taxonomy.
- `Service` — a sellable backlink service record.
- `Package` — bundled offers and tier selection.
- Public routes live in `routes/marketplace.php`.

Service types used at checkout are defined in `config/marketplace.php`: Guest Post, Contextual Link, Text Link, and Niche Edit.

### Cart, checkout, and money

Two cart stacks exist:

- Session marketplace cart: `/cart` (`ShoppingController`) for the public React flow.
- Authenticated order cart: `/orders/cart` (`OrderController`) for the account order flow.

Coupons, loyalty, and first-order discounts are applied through `App\Support\CustomerDiscounts` and `CouponReservation`. Campaigns live on `discount_campaigns`. Admin manages coupons at `/admin/coupons`.

`StripeCheckout` creates a pending `Payment` and a Stripe Checkout session. On success the order is `payment_status = paid` and `order_status = awaiting_approval`. Customers can also buy credit packages into a `Wallet`. Credit reserve and settle endpoints are under `/api/credits`.

Invoices are generated and downloaded as PDF from the customer account.

### Fulfillment

Order status values used in admin filters: `pending`, `awaiting_approval`, `processing`, `completed`. Other stored values that exclude an order from “successful paid” counts: `cancelled`, `refunded`, `failed`.

After approval, each `OrderItem` can have one `OrderAssignment` to a staff user. Staff update status from `/seo`. Articles go through `Article` and `ArticleReview`: staff submit for approval, admin decides at `/admin/articles`, then staff publish. The customer can accept or reject the live backlink from `/customer/backlinks`.

### Admin workspace

`/admin/dashboard` and the controllers under `app/Http/Controllers/Admin/` cover customers, staff, roles, permissions, websites, services, niches, packages, coupons, credit pricing, articles, orders, payments, reports, staff performance, customer statistics, notifications, profile settings, and global branding (logo, wallpaper, favicon).

### Scheduled work

`routes/console.php` runs `discounts:issue` daily. That command issues loyalty and comeback coupons and warns customers before a coupon expires. The scheduler only runs if something calls `php artisan schedule:run` (or the process is supervised in production).

Other commands:

- `admin:create` — make an admin user.
- `publishers:refresh-backlinks {domain}` — one billable DataForSEO refresh. It refuses to run without credentials and an existing publisher domain.

## 8. Data model (short)

Users and access: `users`, `roles`, `permissions`, `staff_profiles`.

Catalogue: `websites`, `niches`, `niche_specifications`, `website_niches`, `services`, `packages`, `seo_metrics`.

Commerce: `carts`, `cart_items`, `orders`, `order_items`, `payments`, `invoices`, `coupons`, `coupon_usages`, `coupon_email_logs`, `discount_campaigns`, `first_order_redemptions`.

Wallet: `wallets`, `credit_packages`, `credit_pricings`, `credit_transactions`, `credit_reservations`, `payment_methods`, `billing_addresses`.

Fulfillment: `order_assignments`, `articles`, `article_reviews`, `publications`, `customer_projects`, `backlink_verifications`, `backlink_reports`, `publisher_reviews`, `saved_websites` (wishlist).

Site: `global_settings`, `notifications`.

Read the matching file in `database/migrations/` before changing a table. Models are in `app/Models/`.

## 9. Testing and style

Feature tests live in `tests/Feature/`. Cover HTTP behaviour there rather than with one-off Tinker scripts. Useful starting points:

- `CustomerPurchaseTest`, `StripeCheckoutTest`, `ReactPublicCheckoutTest` — buy and pay
- `AdminOrderManagementTest`, `OrderAssignmentAndApprovalTest`, `ArticleApprovalTest` — fulfillment
- `AdminAuthenticationTest`, `CustomerAccountTest`, `SeoStaffDashboardTest` — the three portals
- `DiscountCampaignTest`, `AdminCouponManagementTest` — coupons

After PHP edits, format with Pint:

```powershell
vendor/bin/pint --dirty --format agent
```

Follow the existing shape of the neighbouring controller, model, or Blade view. New Laravel files should be created with `php artisan make:` and `--no-interaction`.

## 10. Production notes for the next developer

- Set `APP_ENV=production`, `APP_DEBUG=false`, and a real `APP_KEY`.
- Use a real `APP_URL`, MySQL credentials, and `MAIL_MAILER`.
- Set `STRIPE_SECRET`. The return URL `GET /stripe/checkout/return` verifies the Checkout Session with Stripe. `STRIPE_WEBHOOK_SECRET` and `POST /api/stripe/webhook` can be added later without changing fulfillment.
- Build `frontend/` so `public/app/index.html` is deployed with the app. Also build the root Vite assets if admin or SEO pages depend on them.
- Run migrations. Do not run the demo seeders on production.
- Create the first admin with `php artisan admin:create`.
- Run the scheduler every minute so `discounts:issue` actually fires.
- `publishers:refresh-backlinks` spends DataForSEO credit. Do not loop it over the whole catalogue without a budget.
- Google and Firebase sign-in need the production redirect URIs registered in those consoles.

## 11. Where to change common things

| Task | Start here |
| --- | --- |
| Public page copy for the four services | `config/backlink_services.php` |
| Guest-post / niche-edit labels and checkout product keys | `config/marketplace.php` |
| Which URLs render React | `app/Http/Middleware/ServeReactFrontend.php` |
| React screens | `frontend/src/pages.jsx` and the matching `*-view.jsx` / `account.jsx` |
| JSON shape sent to React | `app/Http/Middleware/NegotiateSpaResponse.php`, `app/Support/SpaViewData.php` |
| Admin order approval and staff assign | `app/Http/Controllers/Admin/OrderController.php` |
| Stripe | `app/Http/StripeCheckout.php`, `app/Http/Controllers/StripeWebhookController.php` |
| Mobile API base URL | `EXPO_PUBLIC_API_URL` and `mobile/src/config.ts` |
| Branding | Admin global settings, `app/Support/SiteSettings.php` |
