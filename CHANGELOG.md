# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning 2.0.0](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.4] - 2026-12-28

Deleting the plugin now removes everything it stored, on every site of a multisite network. No breaking changes — upgrading is a drop-in replacement and needs no action on a site.

### Fixed

- Deleting the plugin now removes everything it stored. On a multisite network, WordPress runs the uninstaller once for the whole network, and it only cleaned the site it ran on: the other sites kept their `smoxy_settings` option, including the API token and the zone's BAN secret, in the database. Every site of the network is now cleaned, including leftover purge notices and the update checker's cron event. On every installation, the bundled update checker's `external_updates-smoxy` option is now removed as well. Nothing changes while the plugin is installed. If you deleted an earlier version from a multisite network, the leftover `smoxy_settings` options can be removed with `wp option delete smoxy_settings --url=<site>`.

## [2.1.3] - 2026-12-09

Marks the plugin as tested with WordPress 7.2 and extends CI to PHP 8.6. No code changes — upgrading is a drop-in replacement and needs no action on a site.

### Compatibility

- Verified against **WordPress 7.2**; `Tested up to` raised from 7.1 to 7.2 in the plugin header and `readme.txt`, so the update details a site shows no longer warn that the plugin is untested with its WordPress version. No code changes were needed: on `main`, the PHPUnit suite and the activate/exercise/uninstall smoke run (which fails on any `PHP Deprecated` line in `debug.log`) resolved WordPress 7.2 on every `WP latest` row (PHP 8.0 through 8.6) and passed, and the suite also passed locally against 7.2 on PHP 8.3. `Requires at least` stays at 6.0, still covered by the `PHP 8.0 / WP 6.0` rows. No action is needed on a site.
- PHP 8.6 became generally available (8.6.0, 2026-11-19), so the PHPUnit and smoke matrices gained a `PHP 8.6 / WP latest` row: the full suite and the activate/exercise/uninstall run (which fails on any `PHP Deprecated` line in `debug.log`) now cover the released PHP 8.6 against the latest WordPress on every push and PR. The trunk canaries stay on 8.6 until the next PHP minor reaches release candidate. `Requires PHP` stays at 8.0 and no matrix row was dropped. CI only — nothing that ships changed.
- The two WordPress-trunk canaries (PHPUnit and smoke) moved from PHP 8.5 to PHP 8.6, which reached release candidate (8.6.0RC5). WordPress trunk now runs on the next PHP before it is generally available, so a deprecation or incompatibility shows up in CI before sites upgrade PHP. The canaries stay advisory (`continue-on-error`, not required checks); the required matrix is unchanged at PHP 8.0 through 8.5. CI only — nothing that ships changed.

## [2.1.2] - 2026-11-07

Updates the bundled update checker library to 6.0. No breaking changes — upgrading is a drop-in replacement and needs no action on a site.

### Changed

- `yahnis-elsts/plugin-update-checker` 5.7 → 6.0, the library that delivers plugin updates from GitHub Releases. 6.0 is a major release of the library, but its changes do not touch how this plugin uses it: it raises the library's own minimum to PHP 7.4 (the plugin requires 8.0) and moves the factory namespace from `v5` to `v6`. The versioned namespace is now `v6p0`, so the `PucFactory` and `enableReleaseAssets()` setup in `smoxy.php` names `v6` and `v6p0`; without that change the release-asset setup would have been skipped silently and sites would have stopped receiving updates. The built plugin zip was installed into a WordPress site to confirm the updater loads. No action is needed on a site.

## [2.1.1] - 2026-10-28

Updates the bundled update checker library to 5.7 and makes releases publish themselves. No breaking changes — upgrading is a drop-in replacement and needs no action on a site.

### Changed

- Releases publish themselves once the version bump is merged: when a version without a tag reaches `main`, the release workflow creates the `vX.Y.Z` tag on that commit and publishes the GitHub Release, so a release no longer needs a tag pushed by hand. The release notes are now the version's section of this changelog, followed by GitHub's list of merged pull requests, so the update details a site shows for a new version describe what changed rather than listing pull request titles.
- `yahnis-elsts/plugin-update-checker` 5.6 → 5.7, the library that delivers plugin updates from GitHub Releases. The upstream release replaces `wp_redirect()` and `htmlentities()` with `wp_safe_redirect()` and `esc_html()`, adds an opt-in `autoupdate` field, and drops Bitbucket OAuth 1 support, which this plugin does not use (it only talks to GitHub). 5.7 renames the library's versioned namespace from `v5p6` to `v5p7`, so the `enableReleaseAssets()` setup in `smoxy.php` now names `v5p7`; the package was installed into a WordPress site and the updater was confirmed to load. No action is needed on a site.

## [2.1.0] - 2026-09-08

Adds managed zone-level cache settings with drift detection, verifies the plugin against WordPress 7.1 and PHP 8.4/8.5, and closes two high-severity advisories in the development toolchain. No breaking changes — upgrading is a drop-in replacement.

### Added

- Zone-level cache settings are now managed alongside the conditional rules, in `Setup\ZoneSettings`. Zones the plugin creates during setup get `cachingAdditionalContentTypes: ["css", "js", "font", "xml_text"]`, `cachingManagedIgnoredUrlParamsEnabled: true` and `stripCacheTagHeaders: true`. Caching stylesheets, JavaScript and fonts at the edge removes a large share of origin traffic on a typical WordPress site; the managed ignored-URL-param list collapses campaign-tagged URLs (`utm_*`, `gclid`, `fbclid`, ...) onto one cache entry; stripping the tag headers keeps the plugin's `X-Cache-Tags` out of visitor-facing responses. `json` is deliberately not enabled — WP REST responses are frequently per-user.
- A zone the user picked during setup rather than created is never modified silently. `Audit` now reports each managed cache setting as OK or drifted, the settings page shows them in a new "Zone cache settings" table, and an "Apply recommended settings" button (new `smoxy_sync_zone_settings` admin-post action) applies them on request. `cachingAdditionalContentTypes` is compared as a subset rather than for equality, so a class the user enabled themselves is not drift and the repair sends the union instead of overwriting the list.
- `Client::patch_zone()` — merge-PATCH against `/api/zones/{id}`, used by the one-click repair.
- `tests/phpunit/ZoneSettingsTest.php` — first test coverage of the hub API client and audit layer (12 tests), stubbing the hub through `pre_http_request`.

### Changed

- Full-cache invalidation now sends `type: all` instead of `type: flushall`. `flushall` is the legacy spelling and keeps working upstream, so this is not a behavior change.
- Zone creation in `Setup\Bootstrap` builds its cache settings from `Setup\ZoneSettings` rather than an inline payload, so creating a zone and repairing one cannot drift apart.

### Fixed

- The `feed` cache tag had nothing to purge. The plugin tags feed responses and invalidates the tag on content changes, but RSS/Atom is only cacheable when the zone enables the `xml_text` content class, which the plugin never set. New zones now enable it, and existing zones surface it as drift.

### Security

- Hardened the API token before it becomes a request header. `Settings::handle_save_token()` applied only `trim()`, which leaves interior CR/LF intact, so a crafted token could append arbitrary headers to every call the site makes to `api.smoxy.eu`. Confirmed by capturing the raw bytes on the wire, where the injected header appeared as its own line. Now uses `sanitize_text_field()`, which folds line breaks to a space and keeps the header value on one line. Exploiting it required `manage_options` and the admin's own token, so this is defence in depth rather than a privilege boundary — but it is a one-word fix, and a regression test now covers it.
- Scoped the `phpcs:disable WordPress.Security.NonceVerification.Missing` comments in `Settings.php`. Each was opened without a matching `phpcs:enable`, so the first one silenced nonce checking from its line to the end of the file — roughly 470 lines covering eight of the ten admin-post handlers. No handler was actually missing its check (all ten call `require_caps()`, which verifies both the capability and the nonce), but the static safety net was off. Verified by appending an unguarded `$_POST` handler to the file: it produced no warnings before, and four errors after.
- Enabled `WordPress.Security.ValidatedSanitizedInput`, which catches superglobals used without sanitizing or unslashing. It ships in the full `WordPress` ruleset but not in `WordPress-Extra`, so it had never run here; it is pulled in on its own rather than by switching rulesets, which would also drag in `WordPress-Docs`. It immediately flagged `$_POST['zone_choice']` and `$_POST['origin_choice']`, now sanitized with `sanitize_key()`. Both were only ever compared against string literals, so neither was exploitable.
- Updated two development dependencies carrying high-severity advisories. Neither ships to users — the release build runs `composer install --no-dev` and the only runtime dependency is `plugin-update-checker` — but both are used by CI, which lints pull requests on a public repository.
  - `wp-coding-standards/wpcs` 3.3.0 → 3.4.1 ([CVE-2026-45293](https://github.com/advisories/GHSA-3pwp-g2mj-5p3v), arbitrary code execution). The `WordPress.WP.EnqueuedResourceParameters` sniff passed the reconstructed `$ver` argument of `wp_enqueue_script()`/`wp_register_script()` through `eval()`, so scanning a crafted file executed it. This project uses the affected `WordPress-Extra` ruleset and runs WPCS on every pull request, so the vector was live: a fork PR containing `wp_enqueue_script( 'h', 's', array(), 'system'( ... ) )` would have run arbitrary commands on the CI runner. Confirmed by reproducing execution on 3.3.0 and confirming it no longer occurs on 3.4.1.
  - `squizlabs/php_codesniffer` 3.13.5 → 3.13.6 ([CVE-2026-67434](https://github.com/advisories/GHSA-hmqg-cxww-wqhq), command injection through filenames containing shell metacharacters). Only the `Gitblame`, `Hgblame` and `Svnblame` reports are affected; every invocation here uses `--report=full`, so this one was not exploitable as configured.
  - Pulled in as transitive updates: `phpcsstandards/phpcsutils` 1.2.3, `phpcsstandards/phpcsextra` 1.5.1, `dealerdirect/phpcodesniffer-composer-installer` v1.2.1. `composer.json` is unchanged — the existing constraints already allowed the patched releases — and no runtime dependency moved.

### Compatibility

- Verified against **WordPress 7.1** and **PHP 8.4 / 8.5**; `Tested up to` raised from 7.0 to 7.1. No code changes were needed. Each version was checked with a full activate/exercise/uninstall run under `WP_DEBUG` (no plugin diagnostics logged), the PHPUnit suite, PHPStan level 8, WPCS and PHPCompatibility. The plugin calls 44 PHP internal functions, none deprecated on either version, and neither the plugin nor the bundled `plugin-update-checker` emits the PHP 8.4 implicit-nullable deprecation.
- CI now covers both floors the plugin declares. The PHPUnit and smoke matrices run PHP 8.0 through 8.5 (`Requires PHP: 8.0` was previously never tested — the lowest job was 8.1), plus a WordPress 6.0 job for `Requires at least: 6.0`, which every matrix entry had been skipping in favour of `latest`. PHP 8.0 and 8.1 are EOL upstream but still run roughly 15% of WordPress installs, and `Requires PHP` gates update delivery, so both stay supported and tested.
- The WordPress 6.0 job also exercises the `\Requests` legacy-alias branch in `Purger::purge_urls()` for the first time; WordPress 6.2+ only reaches the `\WpOrg\Requests\Requests` path, so that fallback had no coverage.
- Tooling jobs moved off PHP 8.1, which reached end of life in December 2025: PHPStan, WPCS, PHP-Compatibility and the release build now run on 8.4. Output is unchanged — PHPStan takes `phpVersion` from its config and dependency resolution is pinned by `composer.platform.php`. The two WordPress-trunk canaries moved from 8.3 to 8.5 so the forward-looking job pairs newest WordPress with newest PHP.
- Re-checked the plugin's 13 hub API endpoints against the current OpenAPI spec: no breaking changes, none deprecated, and request/response shapes, query parameters and condition enums all still match.
- Purging deliberately stays on the edge BAN protocol. The hub's `POST /api/zones/{zoneId}/cache/clear` endpoint is rate-limited to one clear per zone every 5 seconds and is documented as unsuited to routine, application-driven invalidation.

### Docs

- `readme.txt`: new "Behind Cloudflare?" section — Cloudflare blocks `PURGE` outright and its DDoS protection may block `BAN`, so proxied sites need a DNS-only subdomain for invalidation traffic. Also corrected the External Services section, which still described the old `flushall` directive.
## [2.0.0] - 2026-07-05

Major release: the plugin now talks to the new Smoxy Hub API. The previous `hub.smoxy.eu/api/v2` API was shut off upstream, so older plugin versions can no longer run the setup wizard, rule audit, or hostname management — updating is required. Edge-cache purging (BAN) is unaffected and keeps working on old and new versions alike.

### Changed

- Migrated the hub API client to the new Smoxy Hub API at `https://api.smoxy.eu` (the previous `https://hub.smoxy.eu/api/v2` API was replaced wholesale). Authentication now uses the documented `X-API-TOKEN` header instead of the `Authorization: Bearer` workaround.
- Conditional rules are now managed through the `/api/zones/{zoneId}/configuration-rules` resource: rule ids are UUIDs, `expressions`/`rules` became `conditions` (with `logic`, `field`, `operator`, `target`, `value`) and `settingsOverrides`, `stop` became `stopOnMatch`, and the images rule narrows the static cache key via `settingsOverrides.cachingStaticCacheKey.varyByHostname = false`. Condition fields renamed: `cookies` → `cookie`, `args` → `queryParam`.
- Rule ordering is a plain `order` field (1-based, honored on create, re-sequenced on update) — the dedicated `/conditional-rule/{id}/position` PATCH endpoint and `Client::patch_conditional_rule_position()` are gone; the images rule pins `order: 1` directly in its payload.
- Zone creation sends `organization` as an IRI, the lowercase `tag` enum (`prod`/`stage`/`dev`), a `defaultBackend` (`{type: "origin", id: <uuid>}`) instead of the old `origin` field, and flat `enabled`/`securityEnabled`/`cachingDynamicEnabled`/`cachingStaticEnabled` flags instead of the `configurations` object. The BAN secret is read from the zone's top-level `banToken` (was `configurations.token`).
- Hostnames are org- and zone-scoped now: lookup via `GET /api/organizations/{organizationId}/hostnames?q=`, creation via `POST /api/zones/{zoneId}/hostnames` with `name` (was a flat `/api/v2/hostnames` collection with `hostname`), and a zone-to-zone move is a merge-PATCH within the hostname's current zone with the target zone as an IRI. Hostname and origin-server ids are UUIDs.
- The edge BAN protocol (`ingress.smoxy.eu`, `secret`/`tags`/`type: flushall` headers) is unchanged and the `Purger` is untouched — only the hub API integration moved.

## [1.1.0] - 2026-05-22

### Added

- Attachment-driven edge-cache invalidation: when an image is uploaded, regenerated, edited, or deleted, every known size variant (full image, pre-`-scaled` original, and each entry under `metadata['sizes']`) is BAN'd at the edge. Listens to `wp_update_attachment_metadata` and `delete_attachment`, deduplicates URLs across the request, and dispatches at `shutdown`. Non-image attachments are skipped.
- `Purger::purge_urls( array $urls )` — parallel BAN dispatcher that issues all URL invalidations in one batch via the WordPress-bundled `Requests::request_multiple()` (curl_multi under the hood), instead of looping `wp_remote_request`. Exposes a `smoxy_pre_purge_urls` filter as a test/extension seam.
- Fourth managed conditional rule "WordPress: cache images on URI only" (`RuleDefinitions::KEY_IMAGES`). Matches requests whose URI ends in `.png`, `.jpeg`, `.jpg`, `.gif`, `.webp`, `.avif`, or `.svg`, narrows the cache key to URI only via the v2 `vary_cache` action (`host_vary_enabled=false`, `cookie_vary_params=[]`), and sets `stop=true` so downstream conditional rules are skipped for image responses. Pinned to position 1 on the zone via the dedicated `/conditional-rule/{id}/position` PATCH endpoint (the hub assigns positions sequentially on create and ignores `position` in the create payload); the existing WordPress bypass rules shift to positions 2–4.
- `Client::patch_conditional_rule_position()` for the position endpoint, and a `reconcile_position()` step in `Bootstrap::ensure_rules()` and the per-rule "fix" action in `Settings` that aligns rules with a declared `expected_position` after create or patch.

### Changed

- `make install` and `make build-dev` now run `composer install` inside a `composer:2` Docker container instead of on the host. The container is bind-mounted to the project directory only, runs as the host UID/GID, and pins `COMPOSER_HOME`/`COMPOSER_CACHE_DIR` inside the container — so a malicious package's post-install scripts cannot reach the host shell or read host secrets.
- `Audit::find_drift()` now also compares the `stop` flag and (when the rule definition declares `expected_position`) the rule's position between the expected payload and the remote rule, so the images rule is flagged as drifted if either is changed on the hub. Rules without an `expected_position` (the three bypass rules) keep the previous behavior — users may reorder them freely without triggering drift alerts.
- `Audit` report now includes `remote_position` per rule so the settings panel and bootstrap can pin a rule's slot without re-listing.

### Docs

- Rewrote `README.md` and `readme.txt` to lead with the WooCommerce value proposition (cart/checkout always live, variant-price-edit handling, stock invalidation) and the three smoxy pillars — edge caching, image optimization (WebP/AVIF/SSIM), and the WAF/security layer. Added the headline performance numbers and customer references from smoxy.eu.

## [1.0.1] - 2026-05-21

No functional changes — version bump to exercise the in-WordPress update flow against an existing v1.0.0 install.

## [1.0.0] - 2026-05-21

Initial public release. Connects WordPress to the [smoxy](https://www.smoxy.eu) edge cache service and keeps the cache in sync with site changes.

### Added

- Connects WordPress to smoxy's ingress API and authenticates with a per-zone secret token.
- Automatic edge-cache invalidation when content changes — posts, comments, terms, menus, widgets, theme, site settings.
- WooCommerce-aware invalidation: variation saves purge the parent product; stock and stock-status changes (admin, REST, order-driven decrement) purge the affected product or its parent; `save_post_product`, `woocommerce_update_product`, `woocommerce_new_product` and `woocommerce_update_product_variation` invalidate the parent product cache so price-only and meta-only changes are picked up.
- "Purge smoxy cache" button in the WordPress admin bar.
- Settings page under **smoxy → Settings** with purge-all, purge-by-URL and purge-by-tag tools.
- API-driven setup wizard: paste an API token from the [smoxy hub](https://hub.smoxy.eu) and the plugin lists organizations, lets you pick or create a zone (with origin pick-or-create using the server's IP), and registers this site's hostname automatically. The BAN secret is read from `zone.configurations.token` — no manual copy-paste.
- Auto-creation and audit of three conditional bypass rules on the bound zone — for logged-in WordPress users (matched via the `wordpress_logged_in_<md5(siteurl)>` cookie), WooCommerce/account paths (cart, checkout, my-account, product, `add-to-cart`, `wc-api`), and the wp-admin backend — so HTML caching no longer serves the admin bar or transactional flows to authenticated users.
- Status panel that audits the three bypass rules against the bound zone and offers per-rule one-click re-create / fix.
- Hostname conflict handling: when this site's hostname is already attached to a different smoxy zone after creating a new one, the connected view shows a warning with a "Move hostname to this zone" action.
- In-WordPress update notifications: the plugin checks the GitHub Releases for new versions on WordPress's normal update schedule and surfaces the standard "new version available" notice on the Plugins screen with one-click install. Powered by [`yahnis-elsts/plugin-update-checker`](https://github.com/YahnisElsts/plugin-update-checker), configured to pull the published `smoxy-X.Y.Z.zip` release asset.
- Internationalisation via the `smoxy` text domain (POT in `languages/`).
- Tested up to WordPress 7.0 (verified against the WP 7.0 PHPUnit test library).
- `Makefile` with `release-{patch,minor,major}` targets and a `build-dev` target that produces an upload-ready dev zip in `dist/`, mirroring the release workflow.
- GitHub Actions workflows: `lint`, `phpunit`, `plugin-check`, `smoke`, and `release` (builds zip + tar.gz on `v*` tag push and publishes a GitHub Release).
- `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, `SECURITY.md`, `CHANGELOG.md`.

[Unreleased]: https://github.com/smoxy-eu/wordpress-plugin/compare/v2.1.4...HEAD
[2.1.4]: https://github.com/smoxy-eu/wordpress-plugin/compare/v2.1.3...v2.1.4
[2.1.3]: https://github.com/smoxy-eu/wordpress-plugin/compare/v2.1.2...v2.1.3
[2.1.2]: https://github.com/smoxy-eu/wordpress-plugin/compare/v2.1.1...v2.1.2
[2.1.1]: https://github.com/smoxy-eu/wordpress-plugin/compare/v2.1.0...v2.1.1
[2.1.0]: https://github.com/smoxy-eu/wordpress-plugin/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/smoxy-eu/wordpress-plugin/compare/v1.1.0...v2.0.0
[1.1.0]: https://github.com/smoxy-eu/wordpress-plugin/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/smoxy-eu/wordpress-plugin/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/smoxy-eu/wordpress-plugin/releases/tag/v1.0.0
