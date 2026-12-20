# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: 1.2.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.2` branch.

### Requirements

- PHP 8.5 or later.
- jdz/cspmaker 2.0.
- PHPUnit 13 for the package's own tests.

### Types

Every file declares `strict_types=1`, and the untyped parameters and returns get a type. A value of the wrong scalar type is then a `TypeError` instead of being converted: a config read from YAML that gives an int where a string is expected (an expiry in seconds, a status code) must be cast or quoted. A subclass that overrides a method must declare the same types.

### Removed

| Removed | Use |
|---|---|
| `JDZ\HtaccessMaker\Csp` (deprecated since 1.1.0) | `JDZ\CspMaker\CspBuilder` or `JDZ\CspMaker\Policy` (`addToGroup($g, $items)` → `add($g, $items)`, with `$overwrite` → `set($g, $items)`; `merge()` → one `add()` / `set()` per directive) |
| `Header::withVary()` (a no-op since 1.0.9) | nothing: drop the call; `setCondition('!dont-vary')` suppresses a header per request |
