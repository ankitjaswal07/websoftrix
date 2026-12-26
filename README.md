# Websoftrix for WordPress

A WordPress-native conversion of the audited 58-file Websoftrix Next.js source ZIP. The package contains a theme, a companion core plugin, and a separate conservative demo importer.

## Components

- `websoftrix/` — the `websoftrix` theme, including templates, local fonts, styles, search, chat, diagnostics, and Solution Architect UI.
- `websoftrix-core/` — the `websoftrix-core` plugin: content types, rewrites, enquiries, REST endpoints, diagnostics, Arun chat, and the Operations Console.
- `websoftrix-demo-import/` — the `websoftrix-demo-import` plugin: source-audited JSON content, local demo media, idempotent import, and fingerprint-based removal.

## Requirements

- WordPress 6.4 or newer (validated with WordPress 6.8.3).
- PHP 7.4 or newer (validated with PHP 8.3.33 through PHP-Wasm).
- Pretty permalinks for the source path-based URLs. On a fresh install the importer selects `/%postname%/` when no permalink structure exists; an existing structure is preserved.
- A working host mail configuration if email notifications are required. Enquiries are stored even when `wp_mail()` is unavailable.

## Installation

1. Copy `websoftrix-core/` and `websoftrix-demo-import/` into `wp-content/plugins/`.
2. Copy `websoftrix/` into `wp-content/themes/`.
3. In WordPress admin, activate **Websoftrix Core**, then **Websoftrix Demo Import**, and activate the **Websoftrix** theme.
4. Open **WordPress admin → Demo Import → Import demo content**.
5. Review the imported content and unverified-demo notices. Configure the Operations Console, contact recipient, and any optional provider settings before launch.

The importer requires Core. It does not overwrite an unrelated record that already owns a requested slug.

## Source route mapping

| Source route | WordPress implementation |
| --- | --- |
| `/` | Static front page |
| `/about/` | About page |
| `/services/` | Service post-type archive |
| `/services/{category}/` | Service category archive |
| `/services/{category}/{service}/` | Service detail |
| `/work/` | Project post-type archive |
| `/work/{project}/` | Project detail |
| `/insights/` | Posts page / insights archive |
| `/insights/{slug}/` | Insight post detail |
| `/contact/` | Native enquiry form |
| `/lab/` | Native Diagnostic Lab |
| `/architect/` | Native Solution Architect |
| `/admin/` | Login redirect to the protected WordPress Operations Console |

The theme also includes search, a command palette, a themed 404 page, and native WordPress admin screens.

## Native features

### Enquiries and Solution Architect

The contact form uses `admin-post.php`, a nonce, required consent, validation, rate limiting, and a honeypot. It accepts `service`, `blueprint`, and `project` query parameters and preserves multiline blueprints. The Solution Architect generates a deterministic scoping blueprint and links it to the contact form. A blueprint is a planning aid, not a quote or verified estimate.

The REST compatibility endpoint is `POST /wp-json/websoftrix/v1/inquiries`; management routes require `manage_options`.

### Diagnostic Lab

The lab makes a bounded server-side HTTP request to a public HTTP/HTTPS URL. Private, local, unresolved, credentialed, and non-standard-port targets are blocked. Results describe observable document/header details and explicit heuristics. They are not Lighthouse, CrUX, Core Web Vitals, penetration tests, or full SEO audits. Failed inspections return an error rather than fabricated scores.

### Arun chat

Arun provides rules-based replies by default, local session IDs and secrets, stored private transcripts, quick prompts, browser speech synthesis, browser speech recognition, and conversation reset. Speech features depend on browser support and permission; typed chat remains available. No external AI provider is required.

To use an external provider, an administrator can define `WEBSOFTTRIX_AGENT_API_URL` and `WEBSOFTTRIX_AGENT_API_KEY` in `wp-config.php`. Provider keys are not exposed to public JavaScript.

### Operations Console

The console is available at **WordPress admin → Websoftrix** and through the imported `/admin/` page after login. It covers services, agent settings, transcripts, posts, testimonials, inquiries, scans, and architect modules. Private data and mutations require an administrator session and the appropriate nonce/capability check. Anonymous protected REST requests return 401; logged-in users without `manage_options` receive 403.

## Demo content

The importer preserves these source-audited counts:

| Content | Count |
| --- | ---: |
| Service categories | 10 |
| Services | 26 |
| Insights/posts | 6 |
| Projects | 6 |
| Testimonials | 6 |
| Pages | 7 |

It also imports local media, a primary menu, homepage/posts-page assignments, and 110 source capabilities. The source UI says “120+”; the audited data contains 110.

**Before launch:** clients, projects, awards, metrics, testimonials, pricing, SLA, performance, and Core Web Vitals claims in the source remain unverified demo copy. Project artwork is original concept material, not client screenshots. Replace or remove unverified claims and disable the unverified-demo display as appropriate. The source ZIP did not include local project screenshots or its remote video; those are not represented as bundled verified assets.

## Importer safety

- Demo keys make imports idempotent; reruns skip existing records.
- SHA-256 fingerprints detect post and term customization after import.
- Removal deletes only unmodified records carrying a Websoftrix demo key.
- Customized records, reused media, unrelated content, enquiries, scans, and chat transcripts are retained and reported.
- Original options/theme settings are restored only when they have not been changed by the administrator.
- Rewrite rules are flushed after import settings and removal.

## Validation and limitations

See `VALIDATION.md` for the exact validation results and test environment. Validation used a disposable SQLite WordPress site and PHP-Wasm; it did not perform a live external security audit or verify source business claims. Browser speech behavior and host email delivery still need a final check on the production host.
