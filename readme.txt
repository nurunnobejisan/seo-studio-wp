=== SEO Studio ===
Contributors: nurunnobejisan
Tags: seo, geo, schema, llms.txt, ai, bangla
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SEO & GEO companion: llms.txt generator, JSON-LD schema, AI crawler control, Bangla slug fixer, optional SEO Studio audit.

== Description ==

SEO Studio companion plugin for WordPress. Generates llms.txt, outputs JSON-LD
(Hotel/LodgingBusiness, LocalBusiness, Organization, FAQPage, BreadcrumbList),
publishes an explicit AI crawler policy in robots.txt, fixes Bangla slugs, and
optionally audits with a SEO Studio API you control.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate through the Plugins screen.
3. Configure under Settings > SEO Studio.

== Frequently Asked Questions ==

= Does this plugin require an external SEO Studio server? =
No. `llms.txt`, JSON-LD schema output, AI crawler policy (`robots.txt`), and Bangla slug preservation all work completely locally inside WordPress. The optional audit button only appears if you configure both an API URL and API key.

= How does Bangla slug fixing work? =
When a post title contains Bengali Unicode characters (`\u0980-\u09FF`), WordPress preserves readable Bengali characters with hyphen normalization instead of stripping them to an empty slug.

== Changelog ==

= Unreleased =
* Added WebSite JSON-LD with a SearchAction for the site search.

= 0.1.0 =
* Initial release.

== Upgrade Notice ==

= 0.1.0 =
Initial public release with `llms.txt`, JSON-LD schema, AI crawler policy, Bangla slug handling, and optional SEO Studio audit integration.
