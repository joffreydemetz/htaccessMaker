<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\HtaccessMaker\Module;

use JDZ\HtaccessMaker\Module\RewriteModule;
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
     * - mindWellKnown: passed on to the helpers, which do not use it at present (default false)
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        $config = array_merge([
            'baseUrl' => '/',
            'checkTrailingSlash' => true,
            'versionedFiles' => true,
            'mindWellKnown' => false,
            'domainApps' => [],
            'rules' => [],
            'defaultController' => 'index.php',
        ], $config);

        $this->addRewriteBase($config['baseUrl']);

        if ($config['checkTrailingSlash']) {
            $this->checkTrailingSlash($config['mindWellKnown']);
        }

        // Append custom redirect rules if provided
        if ($config['rules']) {
            $this->appendRules($config['rules']);
        }

        if ($config['versionedFiles']) {
            $this->addVersionedFiles();
        }

        foreach ($config['domainApps'] as $domainApp) {
            $this->addDomainApp($domainApp['domain'], $domainApp['file'], $config['mindWellKnown']);
        }

        $this->addDefaultController($config['defaultController'], $config['mindWellKnown']);
    }

    /**
     * Redirect (301) the URIs that end neither with a slash nor hold a dot to the same URI plus "/".
     *
     * @param bool $mindWellKnown Not used at present.
     */
    public function checkTrailingSlash(bool $mindWellKnown = false): self
    {
        $this->addRewriteCond('%{REQUEST_URI}', '!(/$|\.)');
        $this->addRewriteRule('(.*)$', '%{REQUEST_URI}/', ['R=301', 'L']);
        //$this->addDirective(new Comment('Check trailing slash'));
        // $this->addRewriteCond('%{REQUEST_URI}', '!/$');
        //if ($mindWellKnown) {
        //    $this->addRewriteCond('%{REQUEST_URI}', '!^/.well-known/?.*');
        //}
        //$this->addRewriteCond('%{REQUEST_FILENAME}', '!-f');
        //$this->addRewriteRule('(.*)$', '/$1/', ['L', 'R=301']);
        return $this;
    }

    /**
     * Add custom rewrite lines.
     *
     * @param array<string|array<string, mixed>> $redirects Each entry is a raw line rendered as is,
     * or ['from' => pattern, 'to' => substitution, 'flags' => string[]] (flags default to ['R=301', 'L']).
     */
    public function appendRules(array $redirects): self
    {
        if (!$redirects) {
            return $this;
        }

        //$this->addDirective(new Comment('Route redirects'));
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
    public function addVersionedFiles(): self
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
     * @param bool $mindWellKnown Not used at present.
     */
    public function addDomainApp(string $domain, string $appFile, bool $mindWellKnown = false): self
    {
        $this->addDirective(new Comment('App ' . basename($appFile) . ' controller'));
        $this->addRewriteCond('%{HTTP_HOST}', '=' . $domain);
        //if ($mindWellKnown) {
        //    $this->addRewriteCond('%{REQUEST_URI}', '!^/.well-known/?.*');
        //}
        $this->addRewriteCond('%{REQUEST_URI}', '!^/' . $appFile);
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-f');
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-d');
        $this->addRewriteRule('.*', $appFile, ['L']);
        return $this;
    }

    /**
     * Route the requests that match no existing file or directory to the front controller.
     *
     * @param bool $mindWellKnown Not used at present.
     */
    public function addDefaultController(string $controller = 'index.php', bool $mindWellKnown = false): self
    {
        $this->addDirective(new Comment('Default controller'));
        $this->addRewriteCond('%{REQUEST_URI}', '!^/' . $controller);
        //if ($mindWellKnown) {
        //    $this->addRewriteCond('%{REQUEST_URI}', '!^/.well-known/?.*');
        //}
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-f');
        $this->addRewriteCond('%{REQUEST_FILENAME}', '!-d');
        $this->addRewriteRule('^', $controller, ['L']);
        return $this;
    }
}
