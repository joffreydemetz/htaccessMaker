<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker\Module;

use JDZ\HtaccessMaker\IfModule;
use JDZ\HtaccessMaker\Directive\Comment;

/**
 * Basic Authentication Module
 *
 * This module provides directives for setting up basic authentication
 * in an .htaccess file, allowing for protected areas with user credentials.
 *
 * It supports custom paths that can be accessed without authentication,
 * allowing for more flexible access control.
 *
 * It also allows for specific user agents to bypass authentication,
 * making it easier to integrate with various clients and services.
 *
 * It includes options for setting the authentication realm,
 * allowing for more granular control over access permissions.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class BasicAuthModule extends IfModule
{
    protected array $defaults = [
        'authName' => 'Protected Area',
        'authUserFile' => '/path/to/.htpasswd',
        'allowedPaths' => [],
        'allowedUserAgents' => [],
        'passwordComment' => null,
        'defaultPaths' => true,
    ];

    /**
     * Create the <IfModule mod_auth_basic.c> block, empty until process() or the add methods fill it.
     */
    public function __construct()
    {
        parent::__construct('mod_auth_basic.c');
    }

    /**
     * Process configuration to generate basic authentication directives
     *
     * Config keys:
     * - authName: the AuthName realm (default 'Protected Area')
     * - authUserFile: the AuthUserFile path of the .htpasswd file (default '/path/to/.htpasswd')
     * - defaultPaths: let the favicon manifest.json and browserconfig.xml through (default true)
     * - allowedPaths: Request_URI regexes let through without a password
     * - allowedUserAgents: User-Agent regexes let through without a password (case-insensitive)
     * - passwordComment: a comment always rendered after the directives, even with comments off (default null: none)
     * - enabled: see Container::parseConfig()
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        $this->addDirective(new Comment('Basic Authentication'));

        // Allow default specific paths (like favicon files) if enabled
        if ($config['defaultPaths']) {
            $this->addDefaultPaths();
        }

        // Allow additional paths if provided
        if ($config['allowedPaths']) {
            $this->addAllowedPaths($config['allowedPaths']);
        }

        // Allow specific user agents (like social bots)
        if ($config['allowedUserAgents']) {
            $this->addAllowedUserAgents($config['allowedUserAgents']);
        }

        // Basic authentication setup
        $this->setBasicAuth($config['authName'], $config['authUserFile']);

        // Add password comment if provided
        if ($config['passwordComment']) {
            $this->showPasswordComment($config['passwordComment']);
        }
    }

    /**
     * Configure basic authentication settings
     */
    public function setBasicAuth(string $authName, string $authUserFile): static
    {
        $this->addDirective('AuthName "' . $authName . '"');
        $this->addDirective('AuthType Basic');
        $this->addDirective('AuthUserFile ' . $authUserFile);
        $this->addDirective('Require valid-user');
        $this->addDirective('Order deny,allow');
        $this->addDirective('Deny from all');
        $this->addDirective('Allow from env=ForceAllow');
        $this->addDirective('Satisfy Any');
        return $this;
    }

    /**
     * Add password comment that will always be shown (force comment)
     */
    public function showPasswordComment(string $passwordComment): static
    {
        $password = new Comment($passwordComment);
        $password->setForceComment(true);
        $this->addDirective($password);
        return $this;
    }

    /**
     * Let the requests whose URI matches the regex through without a password
     * (a "SetEnvIf Request_URI ... ForceAllow" line).
     */
    public function addAllowPath(string $path): static
    {
        $this->addDirective('SetEnvIf Request_URI "' . $path . '" ForceAllow');
        return $this;
    }

    /**
     * Let the requests whose User-Agent matches the regex (case-insensitive) through without a password
     * (a "SetEnvIfNoCase User-Agent ... ForceAllow" line).
     */
    public function addAllowUserAgent(string $userAgent): static
    {
        $this->addDirective('SetEnvIfNoCase User-Agent "' . $userAgent . '" ForceAllow');
        return $this;
    }

    /**
     * Let the favicon manifest.json and browserconfig.xml through without a password.
     */
    public function addDefaultPaths(): static
    {
        $this->addDirective('SetEnvIf Request_URI "favicon/manifest\.json$" ForceAllow');
        $this->addDirective('SetEnvIf Request_URI "favicon/browserconfig\.xml$" ForceAllow');
        return $this;
    }

    /**
     * Let several URI regexes through without a password, see addAllowPath().
     *
     * @param string[] $paths
     */
    public function addAllowedPaths(array $paths): static
    {
        foreach ($paths as $path) {
            $this->addAllowPath($path);
        }
        return $this;
    }

    /**
     * Let several User-Agent regexes through without a password, see addAllowUserAgent().
     *
     * @param string[] $userAgents
     */
    public function addAllowedUserAgents(array $userAgents): static
    {
        foreach ($userAgents as $userAgent) {
            $this->addAllowUserAgent($userAgent);
        }
        return $this;
    }
}
