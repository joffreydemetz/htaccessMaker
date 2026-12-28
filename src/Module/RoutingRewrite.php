<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker\Module;

use JDZ\HtaccessMaker\Directive\Comment;

/**
 * Routing
 *
 * Handles URL routing and rewriting for web applications.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class RoutingRewrite extends RewriteModule
{
    /**
     * Add the routing rewrites: RewriteBase, trailing slash redirect, custom rules,
     * versioned files, domain apps and the default front controller, in that order.
     *
     * This module has no "enabled" key: every call adds its directives.
     *
     * Config keys:
     * - baseUrl: the RewriteBase path (default '/')
     * - checkTrailingSlash: redirect URIs without a trailing slash or a dot (default true)
     * - rules: custom lines, see appendRules() (default [])
     * - versionedFiles: map name_123.css to name.css (default true)
     * - domainApps: a list of ['domain' => host, 'file' => front controller] (default [])
     * - defaultController: the front controller of the other requests (default 'index.php')
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        $config = array_merge([
            'baseUrl' => '/',
            'checkTrailingSlash' => true,
            'versionedFiles' => true,
            'domainApps' => [],
            'rules' => [],
            'defaultController' => 'index.php',
        ], $config);

        $this->addRewriteBase($config['baseUrl']);

        if ($config['checkTrailingSlash']) {
            $this->checkTrailingSlash();
        }

        // Append custom redirect rules if provided
        if ($config['rules']) {
            $this->appendRules($config['rules']);
        }

        if ($config['versionedFiles']) {
            $this->addVersionedFiles();
        }

        foreach ($config['domainApps'] as $domainApp) {
            $this->addDomainApp($domainApp['domain'], $domainApp['file']);
        }

        $this->addDefaultController($config['defaultController']);
    }

    /**
     * Redirect (301) the URIs that end neither with a slash nor hold a dot to the same URI plus "/".
     */
    public function checkTrailingSlash(): static
    {
        $this->addRewriteCond('%{REQUEST_URI}', '!(/$|\.)');
        $this->addRewriteRule('(.*)$', '%{REQUEST_URI}/', ['R=301', 'L']);
        //    $this->addRewriteCond('%{REQUEST_URI}', '!^/.well-known/?.*');
        return $this;
    }

    /**
     * Add custom rewrite lines.
     *
     * @param array<string|array<string, mixed>> $redirects Each entry is a raw line rendered as is,
     * or ['from' => pattern, 'to' => substitution, 'flags' => string[]] (flags default to ['R=301', 'L']).
     */
    public function appendRules(array $redirects): static
    {
        if (!$redirects) {
            return $this;
        }

        foreach ($redirects as $redirect) {
            if (is_string($redirect)) {
                $this->addDirective($redirect);
            } else {
                $this->addRewriteRule($redirect['from'], $redirect['to'], $redirect['flags'] ?? ['R=301', 'L']);
            }
        }

        return $this;
    }

    /**
     * Rewrite versioned asset URLs (name_123.css) to the file itself (name.css).
     */
    public function addVersionedFiles(): static
    {
        $this->addDirective(new Comment('Rewrite versioned files'));
        $this->addRewriteRule('^(.+)_(\d+)\.(js|css|png|jpg|jpeg|gif|pdf)$', '$1.$3', ['L']);
        $this->addRewriteRule('^(.+)\.(js|css|png|jpg|jpeg|gif|pdf)\?(\d+)$', '$1.$2', ['L']);
        return $this;
    }

    /**
     * Route the requests to $domain that match no existing file or directory to $appFile.
     *
     * @param string $domain The exact host name.
     * @param string $appFile The front controller path, relative to the RewriteBase.
     */
    public function addDomainApp(string $domain, string $appFile): static
    {
        $this->addDirective(new Comment('App ' . basename($appFile) . ' controller'));
        $this->addRewriteCond('%{HTTP_HOST}', '=' . $domain);
        //    $this->addRewriteCond('%{REQUEST_URI}', '!^/.well-known/?.*');
        $this->addRewriteCond('%{REQUEST_URI}', '!^/' . $appFile);
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-f');
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-d');
        $this->addRewriteRule('.*', $appFile, ['L']);
        return $this;
    }

    /**
     * Route the requests that match no existing file or directory to the front controller.
     */
    public function addDefaultController(string $controller = 'index.php'): static
    {
        $this->addDirective(new Comment('Default controller'));
        $this->addRewriteCond('%{REQUEST_URI}', '!^/' . $controller);
        //    $this->addRewriteCond('%{REQUEST_URI}', '!^/.well-known/?.*');
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-f');
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-d');
        $this->addRewriteRule('^', $controller, ['L']);
        return $this;
    }
}
