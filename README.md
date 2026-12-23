# SEO Studio (WordPress companion) 🇧🇩

Free, open-source WordPress plugin that makes a site more citable to AI
assistants. It generates `llms.txt`, emits JSON-LD, publishes an explicit AI
crawler policy, repairs Bangla slugs, and offers an **optional** audit button
that talks to a SEO Studio service you control.

GitHub: https://github.com/nurunnobejisan/seo-studio-wp

---

## English

### Features

- **llms.txt generator** — title, description, configurable sections and a
  configurable number of recent posts. Regenerated on publish and served at
  `/llms.txt`.
- **JSON-LD output** — Organization, BreadcrumbList, Hotel/LodgingBusiness,
  LocalBusiness and FAQPage, emitted in `wp_head`. Every emitted block is
  checked for its required fields before output.
- **AI crawler policy** — choose `default`, `allow` or `block` per crawler
  (GPTBot, ClaudeBot, PerplexityBot, Google-Extended, Applebot-Extended, CCBot,
  Bytespider, meta-externalagent, …). Only explicit choices are published in
  `robots.txt`; nothing is invented for a crawler you did not set.
- **Bangla slug fixer** — keeps Bengali letters and vowel marks in slugs and
  falls back to a deterministic `bangla-<hash>` token when nothing readable
  remains. No fake romanisation.
- **Optional audit button** — disabled until you set an API URL and key. The
  key is read from `SEO_STUDIO_API_KEY` (env) or a saved option, never from a
  request, and is sent only in an `Authorization` header. Results are labelled
  `measured` or `not measured`; a missing score is never replaced with a guess. A `not_measured` upstream status, an auth failure, a timeout or a non-200 response keeps the score `null` and shows a short reason in the meta box.

### Install

1. Copy this folder into `wp-content/plugins/seo-studio-wp/`.
2. Activate **SEO Studio** in WP Admin → Plugins.
3. Configure under **Settings → SEO Studio**.
4. Visit `/llms.txt` and `/robots.txt` to verify output.

### Optional API configuration

Set both values, or leave both empty to keep the audit button off:

- `SEO_STUDIO_API_KEY` in the environment (preferred), or the API key field in
  Settings.
- `SEO Studio API URL` in Settings, e.g. `https://api.example.com`.

See `.env.example`. `.env` is gitignored and never committed.

### Tests

No PHP installation is needed to read this repo. In CI, PHP 7.4–8.4 runs:

```sh
find . -type f -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
php tests/run.php
```

`tests/run.php` uses tiny WordPress stubs and recorded HTTP fixtures
(`tests/fixtures/audit_response.json` and `audit_not_measured.json`). No network
and no database are used. All tests pass on PHP 7.4, 8.0, 8.2, 8.3 and 8.4.

### Data rule

Measure, label, or leave blank. Unmeasured metrics show **not measured**,
never `0`. The plugin does not claim a crawler was detected; it only publishes
the policy you configured.

### Licence

GPL-2.0-or-later. See `LICENSE`.

---

## বাংলা

SEO Studio একটি ফ্রি ওপেন-সোর্স WordPress প্লাগইন যা আপনার সাইটকে AI
অ্যাসিস্ট্যান্টের কাছে আরও উদ্ধৃতিযোগ্য করে। এটি `llms.txt` তৈরি করে, JSON-LD
দেয়, AI ক্রলার নীতি প্রকাশ করে, বাংলা স্লাগ ঠিক করে এবং ঐচ্ছিকভাবে আপনার নিজস্ব
API দিয়ে অডিট চালায়।

### বৈশিষ্ট্য

- **llms.txt জেনারেটর** — শিরোনাম, বর্ণনা, কনফিগারেবল সেকশন ও সাম্প্রতিক পোস্ট;
  `/llms.txt`-এ পরিবেশিত।
- **JSON-LD** — Organization, BreadcrumbList, Hotel, LocalBusiness, FAQPage;
  প্রয়োজনীয় ক্ষেত্র না থাকলে কিছু বের করা হয় না।
- **AI ক্রলার নীতি** — প্রতিটি ক্রলারের জন্য `default` / `allow` / `block`;
  শুধু আপনি স্পষ্টভাবে যা সেট করেছেন তা robots.txt-এ প্রকাশিত হয়।
- **বাংলা স্লাগ** — বাংলা অক্ষর ও স্বরচিহ্ন রাখা হয়; পড়তে না পারলে নির্ধারিত
  `bangla-<hash>` ফলব্যাক। মিথ্যা রোমানাইজেশন নেই।
- **ঐচ্ছিক অডিট বাটন** — API URL ও কী না দিলে বন্ধ থাকে। কী কখনো রিকোয়েস্ট থেকে
  পড়া হয় না; শুধু Authorization হেডারে পাঠানো হয়। ফলাফল `measured` অথবা
  `not measured` — অনুমান করা হয় না।

### ইনস্টল

`wp-content/plugins/seo-studio-wp/`-এ ফোল্ডারটি রাখুন, Plugins থেকে অ্যাক্টিভেট
করুন, তারপর **Settings → SEO Studio**-তে কনফিগার করুন।

### পরীক্ষা

`php tests/run.php` — ৬০টি টেস্ট, PHP 7.4–8.4-এ পাস। কোনো নেটওয়ার্ক বা ডাটাবেস
লাগবে না।

### ডাটা নীতি

যা মাপা যায় তা মাপুন, লেবেল দিন, নাহলে ফাঁका রাখুন। না মাপা মানে **not
measured**, কখনো `0` নয়।

### লাইসেন্স

GPL-2.0-or-later.
