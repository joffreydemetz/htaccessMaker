# Changelog

## 2.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6) and `jdz/cspmaker ^2.0`. Read [UPGRADE.md](UPGRADE.md) before moving from 1.x. The files rendered from the same config do not change, except where `SecurityRewrite` is left to its defaults.

- **`SecurityRewrite` defaults**: `blockSqlInjection` and `blockShellInjection` are off, and `blacklistHttpMethods` is `TRACE TRACK PUT DELETE`. The two rules match plain substrings, so they blocked `?sort=created`, `?q=selection` or `/upcoming-events`; `HEAD` and `OPTIONS` are what uptime probes and CORS preflights send. A config that sets these keys renders the same rules as before.
- `HtPasswd`: a bcrypt hash has a cost of 8. Apache checks the password on every request, and PHP's own default (12 since PHP 8.4) takes about 230 ms each time. APR1-MD5 stays the default.
- `Csp` and `Header::withVary()`, deprecated in 1.2.0, are removed.
- The `mindWellKnown` parameters of `RoutingRewrite`, which did nothing, are removed.
- `ErrorDocuments` reads a status code given as a string of digits (a quoted YAML value) and refuses one that is not a number.
- Every file declares `strict_types`, the fluent methods return `static`, and rendering a directive no longer changes it.

## 1.2.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- **Changed output — `AntiXSS`**: `X-XSS-Protection`, `X-Content-Type-Options` and `Referrer-Policy` are sent with `always`, like `X-Frame-Options` and HSTS, so redirects and error pages (403, 404, 500) carry them too. `addReferrerPolicy()` passed `always` as a fourth argument the `Header` constructor does not take, so it was dropped. A regenerated `.htaccess` differs by one word on these three lines.
- **Changed output — maintenance mode**: `MaintenanceRewrite` and `RewriteModule::addMaintenanceMode()` escape the page path in their `RewriteCond` patterns (`^/maintenance\.html$`): its dot matched any character. The `RewriteRule` target and the IP conditions are unchanged.
- **Changed output — `BrowserRender`**: its `FilesMatch` pattern escapes the dot (`\.(php|html)$`): `.(php|html)$` also matched `page.xhtml`.
- A module switched off with `process(['enabled' => false])` renders nothing: it still rendered the line its constructor adds (a whole `<IfModule mod_deflate.c>` block with `SetOutputFilter DEFLATE`, or `RewriteEngine On`, `ExpiresActive On`). An empty config keeps that line, as before.
- `PreventCookie` reads its `pattern` key (the static files pattern was always used).
- `MimeTypes`: `includeCommonWeb => false` is honoured (the common web types were added whenever `mimeTypes` was empty). The common web list maps `.js` to `text/javascript` and `.xml` to `application/xml` only: each had a second `AddType`, and the last one won (`application/javascript`, `text/xml`).
- `ErrorDocument` without a value renders no trailing space.
- `Header`: a double quote inside a quoted value is escaped (`\"`). It ended the value, so Apache refused the directive (a 500).
- `HtPasswd::addUser()`:
  - a name that is empty or contains `:`, a carriage return or a line feed throws an `InvalidArgumentException`; such a name broke the file or added a line to it;
  - a third argument `$bcrypt` (default `false`) writes a bcrypt hash (`$2y$`), which Apache 2.4 reads; APR1-MD5 stays the default;
  - the APR1 salt is drawn from the whole 64-character alphabet with `random_int()` (it was 8 distinct characters out of 36, from `str_shuffle()`).
- `Csp` (deprecated shim): `addToGroup()` and `merge()` return the `Csp` itself. With jdz/cspmaker 1.2, a directive created by `merge()` starts from `default-src`'s sources without `'unsafe-inline'`, `'unsafe-eval'` or `'strict-dynamic'`.
- `IfModule::ensureApacheCompatibility()` returns the `IfModule` itself (it returned the parent's result, typed `Container`).
- `Header::withVary()` and `Csp` are `@deprecated`; both are removed in 2.0.0.
- composer.json: `jdz/cspmaker ^1.2` (see above), `symfony/yaml ^7.4.23` for the examples (the release that fixes its advisory). PHPUnit fails on a deprecation.
- Docblocks on the public API. README: what `AntiXSS` sends with `always`, the `refererPolicy` spelling, bcrypt, the `HEAD` method in `SecurityRewrite`'s default list; the changelog moved to this file.

## 1.1.4 — 2026-10-11

- `process(['enabled' => false])` renders nothing (an explicitly disabled module rendered its defaults).
- An `EmptyLine` inside a container renders as a blank line (it was dropped: the two `MaintenanceRewrite` sections were glued).

## 1.1.3 — 2026-10-10

- `SecurityRewrite::addRequestBlocking()` renders patterns Apache can compile (the malformed-URI one had its closing parenthesis escaped: a 500 on every request) and matches `..\` traversal.
- `addUserAgentBlocking()` no longer blocks every crawler (its OR chain ended on `(bot|crawler|spider|scraper)`) and always closes the chain with its rule.
- `RewriteModule::addMaintenanceMode()` redirects off the maintenance page (`R=301`) instead of an internal rewrite.

## 1.1.2 — 2026-10-03

- `HtPasswd` writes only `name:hash` lines, never the clear-text password.

## 1.1.1 — 2026-07-09

- `jdz/cspmaker` is resolved from Packagist (no local path repository).

## 1.1.0 — 2026-07-09

- CSP building moved to `jdz/cspmaker` (new dependency): `CspContainer` builds through `CspBuilder` and accepts `integrations`; `Csp` becomes a deprecated shim over `JDZ\CspMaker\Policy`.

## 1.0.9 — 2026-05-28

- Malformed `Header` / `ExpiresModule` output that made Apache answer 500: `Header::withVary()` is a no-op, `setCondition()` emits `env=…`, `PreventCookie` appends real `Vary` headers, `ExpiresModule` is always wrapped in its `<IfModule>`.

## 1.0.8 — 2026-04-09

- `FilesMatch` / `LimitExcept` show comments by default. Unit tests.

## 1.0.0 to 1.0.7 — 2025-07-31 to 2025-09-09

- Initial release, then fixes: `.well-known` handling in the routing rules, the versioned-files rewrite, comment output.
