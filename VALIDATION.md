# Websoftrix validation report

Validated on 2026-12-26 in a disposable WordPress 6.8.3/SQLite site using PHP-Wasm 8.3.33 and SQLite Database Integration 2.2.23. The test site was reset between import/removal scenarios.

## Static checks

- PHP parser: **55 files, 0 failures** (`websoftrix`, `websoftrix-core`, and `websoftrix-demo-import`).
- JavaScript `node --check`: `app.js`, `chat.js`, and demo-import `admin.js` passed.
- JSON parsing: `demo-content.json` and `source-manifest.json` passed.

## Installation and import

- WordPress installation and activation of Core, Demo Import, and the theme completed successfully.
- First import: **85 created, 0 skipped, no errors, completed=true**.
- Immediate idempotence rerun: **0 created, 79 skipped, no errors, completed=true**.
- Final data-integrity inspection found:
  - 6 posts, 7 pages, 26 services, 6 projects, 6 testimonials, 8 menu items, and 17 attachments.
  - 17 relevant taxonomy terms.
  - **0 invalid structured JSON values** and **0 changed imported fingerprints** before removal testing.

## Routes

**58/58 route checks passed** against the clean imported site:

- 56 HTTP 200 responses, including every one of the 10 category archives, 26 service details, 6 project details, and 6 insight details.
- `/admin/` returned the expected **302 login redirect** to the protected Operations Console.
- `/does-not-exist/` returned the themed **404** page.
- The contact route retained the supplied service, blueprint, and project reference.
- No PHP fatal or parse error was found in the rendered responses.

## Forms and REST/security

- Rendered form and server-validation checks: **7/7 passed**.
- Real form-encoded `admin-post.php` checks: **7/7 passed**.
  - Valid submission redirect and storage.
  - Invalid nonce rejected with 403.
  - Missing consent and invalid email rejected without storage.
  - Honeypot submission not stored.
  - Exactly one valid test enquiry stored; multiline blueprint preserved.
- REST/security checks: **20/20 passed**, including:
  - Anonymous protected admin request: **401**.
  - Logged-in subscriber protected admin/inquiry requests: **403**.
  - Chat secret protection and public rules-based chat.
  - Private-address diagnostic blocking.
  - Mocked live HTTP inspection with no fabricated Core Web Vitals score.
  - Multiline REST inquiry creation, validation, and nonce requirement.
  - Administrator content/inquiry operations and partial-edit preservation.
  - Cross-type delete protection and safe public agent settings.

## Conservative removal

### Clean import

- **93 deleted, 0 retained, no errors**.
- All unmodified demo posts, terms, menu items, and attachments were removed.
- Original WordPress options were restored and unrelated default content remained.
- **6/6 checks passed**.

### Customized import

- **86 deleted, 7 retained, no errors**.
- Edited service, insight, testimonial, and category records were retained.
- The retained category’s imported image was also retained.
- Untouched demo records were deleted; unrelated content and administrator-changed settings were preserved; unchanged settings were restored.
- **14/14 checks passed**.

## Administration

All **8/8 Operations Console tabs** rendered for an administrator: services, agent, transcripts, posts, testimonials, inquiries, scans, and architect.

## Test limitations / launch follow-up

- Diagnostic live HTTP behavior was tested with a mocked response; no live external security audit was performed.
- The PHP-Wasm test environment reported `mail=unsent` because host mail was not configured. The enquiry was still stored; production email delivery requires a working `wp_mail()` configuration.
- Browser speech input/output and permissions need a production-browser check.
- Source business claims, client names, metrics, awards, testimonials, and project artwork remain unverified demo material and must be reviewed before launch.
