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
use JDZ\HtaccessMaker\Directive\RewriteEngine;
use JDZ\HtaccessMaker\Directive\RewriteCond;
use JDZ\HtaccessMaker\Directive\RewriteRule;
use JDZ\HtaccessMaker\Directive\RewriteBase;
use JDZ\HtaccessMaker\Directive\Comment;

/**
 * The <IfModule mod_rewrite.c> block: starts with "RewriteEngine On" and offers
 * helpers to add RewriteBase, RewriteCond and RewriteRule lines. Base of the rewrite modules.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class RewriteModule extends IfModule
{
    /**
     * Create the <IfModule mod_rewrite.c> block, starting with "RewriteEngine On".
     */
    public function __construct()
    {
        parent::__construct('mod_rewrite.c');

        $this->addDirective(new RewriteEngine('On'));
    }

    /**
     * Add a RewriteBase line.
     */
    public function addRewriteBase(string $urlPath): static
    {
        $this->addDirective(new RewriteBase($urlPath));
        return $this;
    }

    /**
     * Add a RewriteCond line.
     *
     * @param string[] $flags e.g. ['NC', 'OR'].
     * @return RewriteCond The added condition, to set it further (e.g. setForceComment()).
     */
    public function addRewriteCond(string $testString, string $condPattern, array $flags = []): RewriteCond
    {
        $rewriteCond = new RewriteCond($testString, $condPattern, $flags);
        $this->addDirective($rewriteCond);
        return $rewriteCond;
    }

    /**
     * Add a RewriteRule line.
     *
     * @param string[] $flags e.g. ['R=301', 'L'].
     * @return RewriteRule The added rule, to set it further (e.g. setForceComment()).
     */
    public function addRewriteRule(string $pattern, string $substitution, array $flags = []): RewriteRule
    {
        $rewriteRule = new RewriteRule($pattern, $substitution, $flags);
        $this->addDirective($rewriteRule);
        return $rewriteRule;
    }

    /**
     * Add the maintenance rewrites: commented-out lines that, once uncommented, serve the
     * maintenance page to every visitor but the allowed IPs, then active lines that redirect
     * the maintenance page to / with a 301.
     *
     * @param string[] $allowedIps The IPs that still see the site.
     * @param string $maintenancePage The URL path of the maintenance page.
     */
    public function addMaintenanceMode(array $allowedIps = [], string $maintenancePage = '/maintenance.html'): static
    {
        $this->addDirective(new Comment('Maintenance mode'));

        // Add IP exclusions - these should always be commented for manual toggle
        foreach ($allowedIps as $ip) {
            $rewriteCond = $this->addRewriteCond('%{REMOTE_ADDR}', '!^' . str_replace('.', '\.', $ip) . '$');
            $rewriteCond->setForceComment(true);
        }

        // Exclude the maintenance page itself - also force commented (a regex: its path is escaped)
        $pagePattern = preg_quote($maintenancePage);
        $maintenanceCond = $this->addRewriteCond('%{REQUEST_URI}', '!^' . $pagePattern . '$');
        $maintenanceCond->setForceComment(true);

        $maintenanceRule = $this->addRewriteRule('$', $maintenancePage, ['L']);
        $maintenanceRule->setForceComment(true);

        $this->addDirective(new Comment('or not to maintenance'));
        $this->addRewriteCond('%{REQUEST_URI}', '^' . $pagePattern . '$');
        // a redirect (a same-host absolute URL without R is an internal rewrite)
        $this->addRewriteRule('^', 'https://%{HTTP_HOST}/', ['L', 'R=301']);

        return $this;
    }
}
