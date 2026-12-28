# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: 1.2.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.2` branch.

### Requirements

- PHP 8.5 or later.
- jdz/cspmaker 2.0.
- PHPUnit 13 for the package's own tests.

### Types

Every file declares `strict_types=1`. A value of the wrong scalar type is a `TypeError` instead of being converted: a config read from YAML that gives a number where a string is expected (`authName: 2026`, an expiry in seconds) must be cast or quoted. The status codes of `ErrorDocuments` are read as numbers or as strings.

The fluent methods return `static`. A subclass that overrides one of them must declare `static` too: `self` is a fatal error.

### Removed

| Removed | Use |
|---|---|
| `JDZ\HtaccessMaker\Csp` (deprecated since 1.1.0) | `JDZ\CspMaker\CspBuilder` or `JDZ\CspMaker\Policy` (`addToGroup($g, $items)` → `add($g, $items)`, with `$overwrite` → `set($g, $items)`; `merge()` → one `add()` / `set()` per directive) |
| `Header::withVary()` (a no-op since 1.0.9) | nothing: drop the call; `setCondition('!dont-vary')` suppresses a header per request |
| the `$mindWellKnown` parameter of `RoutingRewrite::checkTrailingSlash()`, `addDomainApp()` and `addDefaultController()` | nothing: it had no effect. A `mindWellKnown` key left in a config is ignored |

### Changed defaults

`SecurityRewrite::process()` no longer turns on every rule. A config that relied on the defaults and wants the 1.x rules back says so:

```php
$security->process([
    'blockSqlInjection' => true,
    'blockShellInjection' => true,
    'blacklistHttpMethods' => ['HEAD', 'TRACE', 'TRACK', 'OPTIONS', 'PUT', 'DELETE'],
]);
```

`addHttpMethodBlocking()` called without a list blocks `TRACE` and `TRACK`; it also blocked `HEAD`.
