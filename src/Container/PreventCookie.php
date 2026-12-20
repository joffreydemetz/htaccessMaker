<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\HtaccessMaker\Container;

use JDZ\HtaccessMaker\Container\FilesMatch;
use JDZ\HtaccessMaker\Directive\Header;
use JDZ\HtaccessMaker\Directive\FileETag;
use JDZ\HtaccessMaker\Directive\Comment;

/**
 * PreventCookie on FilesMatch
 * 
 * Handles settings to prevent cookies from being set for static files.
 * It allows setting cache control headers, removing cookies, and disabling ETags.
 * 
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class PreventCookie extends FilesMatch
{
    protected string $pattern = '\.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$';

    protected array $defaults = [
        'maxAge' => 31536000, // Default to 1 year
        'removeCookies' => true,
        'setCacheControl' => true,
        'setConnectionHeaders' => true,
        'disableETags' => true,
        'setVaryHeaders' => true,
    ];

    /**
     * Add the cookie, cache and ETag headers the config asks for, inside the
     * <FilesMatch> block of the static file extensions.
     *
     * Config keys:
     * - removeCookies: unset the Cookie and Set-Cookie headers (default true)
     * - setCacheControl: set "Cache-Control: public, max-age=maxAge" (default true)
     * - maxAge: the max-age in seconds (default 31536000, one year)
     * - setVaryHeaders: append Accept-Encoding and User-Agent to Vary (default true)
     * - setConnectionHeaders: append the Connection and Keep-Alive headers (default true)
     * - disableETags: render "FileETag None" (default true)
     * - enabled: see Container::parseConfig()
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        // the pattern of the config, or the static files one (FilesMatch::parseConfig() fills it)
        $this->pattern = $config['pattern'];

        // Remove cookies
        if ($config['removeCookies']) {
            $this->removeCookies();
        }

        // Set cache control
        if ($config['setCacheControl']) {
            $this->addCacheControlHeader('public, max-age=' . $config['maxAge']);
        }

        // Set vary headers
        if ($config['setVaryHeaders']) {
            $this->setVaryHeaders(['Accept-Encoding', 'User-Agent']);
        }

        // Set connection headers
        if ($config['setConnectionHeaders']) {
            $this->setConnectionHeaders([
                'Connection' => 'Keep-Alive',
                'Keep-Alive' => '"timeout=5, max=100"',
            ]);
        }

        // Disable ETags
        if ($config['disableETags']) {
            $this->disableETags();
        }
    }

    /**
     * Add Cache-Control header with specified value
     */
    public function addCacheControlHeader(string $value): self
    {
        $this->addDirective(new Header('Cache-Control', $value, 'set'));
        return $this;
    }

    /**
     * Remove cookie headers from static file responses
     */
    public function removeCookies(): self
    {
        $this->addDirective(new Header('Cookie', null, 'unset'));
        $this->addDirective(new Header('Set-Cookie', null, 'unset'));
        return $this;
    }

    /**
     * Disable ETags for static files
     */
    public function disableETags(): self
    {
        $this->addDirective(new FileETag('None'));
        return $this;
    }

    /**
     * Set Vary headers for proper caching behavior
     *
     * @param string[] $headers Header names, each appended to Vary.
     */
    public function setVaryHeaders(array $headers): self
    {
        // Append each value to the Vary response header. `append` (not `set`)
        // so multiple calls accumulate rather than overwriting; e.g. both
        // "Accept-Encoding" and "User-Agent" end up in Vary.
        foreach ($headers as $header) {
            $this->addDirective(new Header('Vary', $header, 'append'));
        }
        return $this;
    }

    /**
     * Set connection headers for persistent connections
     *
     * @param array<string, string> $headers Header name => value, each rendered as "Header append".
     */
    public function setConnectionHeaders(array $headers): self
    {
        foreach ($headers as $header => $value) {
            $this->addDirective(new Header($header, $value, 'append'));
        }
        return $this;
    }
}
