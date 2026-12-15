# SEO Studio (WordPress plugin)

A lightweight WordPress companion for **SEO and Generative Engine Optimization (GEO)**:
generate `llms.txt`, emit grounded JSON-LD schema, control AI crawler policy, and fix
Bangla slugs — with an optional one-click audit against an SEO Studio API you host.

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue?style=flat-square)](LICENSE)

## Features

| Module | File | What it does |
| --- | --- | --- |
| `llms.txt` generator | `includes/class-llms-txt.php` | Publishes `/llms.txt` describing the site to AI agents |
| JSON-LD schema | `includes/class-schema.php` | Outputs `Hotel`/`LodgingBusiness`, `LocalBusiness`, `Organization`, `FAQPage`, `BreadcrumbList` |
| AI crawler policy | `includes/class-crawlers.php` | Writes an explicit allow/disallow policy into `robots.txt` |
| Bangla slug fixer | `includes/class-bangla-slug.php` | Keeps Bengali permalinks readable and stable |
| Optional audit | `includes/class-audit.php` | Sends the site URL to an SEO Studio endpoint you control |
| Admin UI | `includes/class-admin.php` | Settings screen under **Settings → SEO Studio** |

Everything runs on the site itself: no third-party crawl of your content, no data
leaving the install unless you configure the optional audit endpoint.

## Installation

1. Copy the plugin folder into `wp-content/plugins/` (or upload the zip in **Plugins → Add New**).
2. Activate **SEO Studio**.
3. Open **Settings → SEO Studio** and enable the modules you want.
4. Visit `/llms.txt` and view source on any page to confirm the JSON-LD output.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- No Composer dependencies, no build step

## Plugin layout

```text
seo-studio-wp.php          bootstrap, constants, module loading
includes/class-*.php       one class per module (llms.txt, schema, crawlers, slug, audit, admin)
assets/                    admin CSS/JS
readme.txt                 WordPress.org plugin directory readme
```

## Development

There is no build step — edit the PHP files directly. A CI workflow syntax-checks
every PHP file with `php -l` and verifies the plugin header:

```bash
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
```

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
