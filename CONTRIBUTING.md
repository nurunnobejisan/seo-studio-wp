# Contributing to SEO Studio WP

Contributions are welcome! Look for open issues labeled [`good first issue`](https://github.com/nurunnobejisan/seo-studio-wp/labels/good%20first%20issue) or propose improvements via an issue first.

## Local Setup & Verification

Requires PHP 7.4+ (tested up to PHP 8.4):

```bash
git clone https://github.com/nurunnobejisan/seo-studio-wp.git
cd seo-studio-wp
for f in seo-studio-wp.php includes/*.php; do php -l "$f"; done
php tests/UnitTest.php
```

## Coding & Security Standards

- Follow [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).
- Guard every PHP file with `if ( ! defined( 'ABSPATH' ) ) { exit; }`.
- Sanitize all inputs (`sanitize_text_field`, `esc_url_raw`, `absint`, `wp_unslash`) and escape all outputs (`esc_html`, `esc_attr`, `wp_json_encode`).
- Protect all admin actions and AJAX endpoints with `check_ajax_referer` / nonces and `current_user_can`.
- Never fabricate scores or metrics — return `"not measured"` when upstream data is unavailable.
