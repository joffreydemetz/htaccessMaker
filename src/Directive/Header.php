<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\HtaccessMaker\Directive;

use JDZ\HtaccessMaker\Directive;

/** 
 * Header directive for managing HTTP headers in .htaccess files.
 * This directive allows you to set, modify, or remove HTTP headers for responses.
 * It can be used to control caching, security policies, and other aspects of HTTP responses.
 * 
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Header extends Directive
{
    protected string $name = 'Header';

    private string $header;
    private ?string $value;
    private string $action;
    private bool $always = false;
    private bool $vary = false;
    private string $condition = '';

    /**
     * @param string $header The header name.
     * @param string|null $value The header value; null renders no value (as for unset).
     * @param string $action The Header action (set, append, unset, ...); '' means set.
     */
    public function __construct(string $header = '', ?string $value = null, string $action = '')
    {
        $this->header = $header;
        $this->value = $value;
        $this->action = $action ? $action : 'set';
    }

    /**
     * Add the "always" condition, so the header is also sent on error responses.
     */
    public function withAlways(bool $always = true): self
    {
        $this->always = $always;
        return $this;
    }

    /**
     * No effect on the output: Apache's Header directive has no vary token. Kept so older
     * callers still work; use setCondition('!dont-vary') to skip the header per request.
     *
     * @deprecated since 1.2.0, removed in 2.0.0: drop the call, it changes nothing.
     */
    public function withVary(bool $vary = true): self
    {
        $this->vary = $vary;
        return $this;
    }

    /**
     * Set the condition rendered at the end of the line: "env=..." and "expr=..." are kept
     * as given, a bare variable name ("foo", "!foo") becomes "env=foo" / "env=!foo".
     */
    public function setCondition(string $condition): self
    {
        // Apache requires conditions in `env=[!]varname` or `expr=expression` form.
        // Allow callers to pass bare `!foo` / `foo` (they meant an env var) and
        // wrap it; pass `env=...` / `expr=...` through verbatim.
        if ($condition !== '' && !str_starts_with($condition, 'env=') && !str_starts_with($condition, 'expr=')) {
            $condition = 'env=' . $condition;
        }
        $this->condition = $condition;
        return $this;
    }

    /**
     * Render "[always] action [header] [value] [condition]", the value quoted when it needs it.
     * The value is dropped for the unset action.
     */
    public function value(): string
    {
        if ('unset' === $this->action) {
            $this->value = null;
        }

        $parts = [];

        if ($this->always) {
            $parts[] = 'always';
        }

        $parts[] = $this->action;

        // `withVary()` is a no-op — there is no `vary` token in Apache's
        // Header directive grammar. Use `setCondition('!dont-vary')` (which
        // wraps as `env=!dont-vary`) to suppress the header per request.
        // The $vary property is kept for backward-compat with callers that
        // still call ->withVary(); previously it emitted a bogus `vary`
        // token that caused Apache "Too many arguments to directive" 500s.

        if ($this->header) {
            $parts[] = $this->header;
        }

        if (null !== $this->value) {
            $parts[] = $this->quoteIfNeeded($this->value);
        }

        if ($this->condition) {
            $parts[] = $this->condition;
        }

        return implode(' ', $parts);
    }

    /**
     * Add quotes around header values if needed based on Apache rules
     */
    private function quoteIfNeeded(string $value): string
    {
        // If already quoted, leave as-is
        if (str_starts_with($value, '"') && str_ends_with($value, '"')) {
            return $value;
        }

        if ($value === '') {
            return '""';
        }

        // Values that need quotes: contain spaces, semicolons, commas, hyphens, special chars
        if (preg_match('/[\s;,=\'"()<>\-\/]/', $value)) {
            // Apache reads \" as a quote inside a quoted argument
            return '"' . str_replace('"', '\\"', $value) . '"';
        }

        // Single words like DENY, SAMEORIGIN, nosniff don't need quotes
        return $value;
    }
}
