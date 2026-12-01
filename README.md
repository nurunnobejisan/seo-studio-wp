# SEO Studio WP

[![CI](https://github.com/nurunnobejisan/seo-studio-wp/actions/workflows/ci.yml/badge.svg)](https://github.com/nurunnobejisan/seo-studio-wp/actions/workflows/ci.yml)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](LICENSE)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4.svg)](https://www.php.net/)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759B.svg)](https://wordpress.org/)

Free companion WordPress plugin for [SEO Studio](https://github.com/nurunnobejisan/SEO-Studio) that adds `/llms.txt`, JSON-LD structured data, explicit AI crawler controls, and Bangla Unicode slug preservation. Designed for WordPress publishers, hospitality sites, and Bangla-language blogs seeking technical SEO and Generative Engine Optimization (GEO) readiness.

## Key Features

- **`/llms.txt` Generator (`class-llms-txt.php`):** Dynamically builds and caches a Markdown `/llms.txt` endpoint with configurable sections and recent published posts.
- **JSON-LD Schema Output (`class-schema.php`):** Emits validated Schema.org markup (`Organization`, `BreadcrumbList`, `Hotel`, `LocalBusiness`, `FAQPage`) with `JSON_HEX_TAG` script-breakout safety.
- **AI Crawler Policy (`class-crawlers.php`):** Appends deterministic `User-agent` `Allow: /` or `Disallow: /` rules to WordPress `robots.txt` for major AI bots (`GPTBot`, `OAI-SearchBot`, `ClaudeBot`, `PerplexityBot`, `Google-Extended`, etc.).
- **Bangla Slug Preservation (`class-bangla-slug.php`):** Repairs empty or mangled `post_name` slugs for Bengali titles (`\u0980-\u09FF`) without invented transliteration, falling back deterministically if needed.
- **Optional Audit Bridge (`class-audit.php`):** Adds a nonce-protected editor metabox button when both API URL and key (`SEO_STUDIO_API_KEY` or WP option) are configured, reporting scores honestly or `"not measured"`.

## Architecture & Data Flow

```mermaid
flowchart LR
    WP["WordPress Hooks (plugins_loaded / wp_head / robots_txt / sanitize_title)"]
    WP --> LLMS["class-llms-txt.php -> /llms.txt"]
    WP --> SCHEMA["class-schema.php -> JSON-LD in wp_head"]
    WP --> CRAWL["class-crawlers.php -> robots.txt policy"]
    WP --> SLUG["class-bangla-slug.php -> Unicode post_name"]
    WP --> ADMIN["class-admin.php (Settings > SEO Studio)"]
    ADMIN --> AUDIT["class-audit.php (AJAX + Nonce) <--> SEO-Studio API"]
```

## Quickstart

### Install in WordPress

```bash
git clone https://github.com/nurunnobejisan/seo-studio-wp.git
cp -r seo-studio-wp /path/to/wordpress/wp-content/plugins/
```

1. Activate **SEO Studio** under **Plugins** in WordPress Admin.
2. Configure `/llms.txt` post count, schema types, AI crawler policy, and optional API credentials under **Settings → SEO Studio**.
3. Optionally set `SEO_STUDIO_API_KEY` in your environment (see `.env.example`) instead of storing the key in the database.

### Run Local Lint & Unit Tests

```bash
for f in seo-studio-wp.php includes/*.php; do php -l "$f"; done
php tests/UnitTest.php
```

## Project Structure

```text
seo-studio-wp/
├── seo-studio-wp.php              # Plugin bootstrap & WordPress hook registration
├── readme.txt                     # WordPress.org plugin directory manifest
├── assets/
│   └── audit.js                   # jQuery metabox trigger for optional post audits
├── includes/
│   ├── class-admin.php            # Settings page, register_setting & input sanitizers
│   ├── class-audit.php            # Optional SEO Studio API bridge & AJAX handler
│   ├── class-bangla-slug.php      # Bengali Unicode slug preservation filter
│   ├── class-crawlers.php         # Deterministic AI crawler rules for robots.txt
│   ├── class-llms-txt.php         # /llms.txt builder & virtual endpoint
│   └── class-schema.php           # JSON-LD emitter & field validator
├── tests/
│   └── UnitTest.php               # Standalone PHP unit tests with WP stubs
├── .env.example                   # Optional SEO_STUDIO_API_KEY placeholder
└── .github/workflows/ci.yml       # PHP syntax lint & unit test CI
```

## Ecosystem

Part of the [`nurunnobejisan`](https://github.com/nurunnobejisan/nurunnobejisan) Search + AI ecosystem:

- [`SEO-Studio`](https://github.com/nurunnobejisan/SEO-Studio) — Universal SEO & GEO auditing web app and Chrome MV3 extension
- [`seo-visibility-report`](https://github.com/nurunnobejisan/seo-visibility-report) — Python crawl & performance pipeline for SEO visibility reports
- [`banglish-normalizer`](https://github.com/nurunnobejisan/banglish-normalizer) — Detection, transliteration, and normalization for Banglish & Bangla text

## Contributing & License

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md) and check [open issues](https://github.com/nurunnobejisan/seo-studio-wp/issues).

Licensed under [GPL-2.0-or-later](LICENSE) (WordPress plugin standard). Copyright (c) 2026 Nurunnobe Jisan.
