# datarunix-platform

The platform behind [datarunix.com](https://www.datarunix.com): the public website of a B2B software product
sold in Romania, and the admin application the business runs on, from the first contact with a customer
to the signed contract, the invoice and its submission to the Romanian tax authority (ANAF).

Built with **PHP 8.1+ / CodeIgniter 4 / MySQL / Bootstrap / vanilla JavaScript**.

> The product's own licensing and cloud API (license checks, trials, releases, cloud storage) is
> intentionally **not** part of this repository.

## What it does

**Customers and contracts**
- Customer records with billing and shipping addresses, company data prefilled from **ANAF** (Romania) or **VIES** (EU)
- Contract packages generated from HTML templates (contract, specifications, SLA, price list, DPA) and rendered to **PDF**
- **Online document signing**: the customer gets a personal link by e-mail, confirms with a one-time code, signs in the browser; every signature is recorded with its evidence

**Billing**
- Proforma → payment → invoice flow with reminders and automatic cancellation of unpaid proformas
- **e-Factura**: UBL 2.1 / CIUS-RO invoice XML, OAuth2 authorization with ANAF, upload and status polling, encrypted token storage
- VAT payer and non-payer invoices handled correctly (category S vs O, EN 16931 rule BR-O-02)

**Security**
- Admin login with **two-factor authentication (TOTP)**, brute-force protection (`LoginGuard`) and password reset
- Roles with per-module permissions
- Security headers filter, CSRF protection, Cloudflare Turnstile on public forms, GeoIP lookup
- All credentials read from `.env`

**Website and content**
- Bilingual site (Romanian / English) with language-aware URLs and an admin-editable translation dictionary
- Pages, posts, FAQ, menus, banners, products, comments, all managed from the admin
- Educational campaign section ("data safety in your company") with print-ready A4 issues and a short self-assessment test
- Electronic business card: public card page, vCard download, QR code installable as a small PWA, lead and visit tracking
- SEO: XML sitemaps, `llms.txt` for AI crawlers, Open Graph images, 301 redirects

## Structure

```
app/
  Config/        Routes, site configuration (Custom.php), filters
  Controllers/   Admin/ and Frontend/
  Libraries/     EfacturaClient, EfacturaXml, TaxLookup, DocumentSigner, DocumentPdf,
                 BillingPlan, Totp, LoginGuard, PasswordReset, GeoIp, OrderLink, ...
  Libraries/Documents/templates/   HTML templates of the contract documents
  Models/        Admin/ and Frontend/
  Views/         admin/ and frontend/datarunix/
public/          front controller, .htaccess, the site's own CSS / JS / images
tests/           PHPUnit: unit tests and database tests
```

Conventions used across the project: a multilingual `l()` helper, `_info` tables for translated content,
`{table}_id` primary keys and audit fields on every table. Errors in libraries are returned as codes or
dictionary keys, so the user-facing text stays translatable.

## Tests

```bash
composer install
vendor/bin/phpunit
```

Unit tests cover e-Factura XML, ANAF/VIES lookups, TOTP, login throttling and billing plans; database tests
cover the billing flow (proforma to e-Factura), customer documents, document signing and the business card.

## Running it

```bash
composer install
cp env.example .env      # database, SMTP, encryption key, Turnstile, e-Factura
php spark serve
```

The database dump, uploaded files, the admin panel's commercial template and the product's API are not included,
so the repository is meant for reading the code rather than running a full copy of the site.

## License

Shared for review and reference. All rights reserved. Third-party libraries keep their own licenses.
