<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker\Container;

use JDZ\HtaccessMaker\Container;
use JDZ\HtaccessMaker\Directive\Header;

/**
 * Anti-XSS Headers Container
 * This container provides directives to set various HTTP headers
 * that help mitigate cross-site scripting (XSS) attacks.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class AntiXSS extends Container
{
    protected array $defaults = [
        'xssProtection' => '1; mode=block',
        'frameOptions' => 'SAMEORIGIN',
        'contentTypeOptions' => 'nosniff',
        'refererPolicy' => 'strict-origin-when-cross-origin',
        'strictTransportSecurity' => '',
    ];

    /**
     * Add the anti-XSS security headers (each one "Header always ...") the config asks for.
     *
     * Config keys (an empty value skips the header):
     * - xssProtection: X-XSS-Protection value (default '1; mode=block')
     * - frameOptions: X-Frame-Options value (default 'SAMEORIGIN')
     * - contentTypeOptions: X-Content-Type-Options value (default 'nosniff')
     * - refererPolicy: Referrer-Policy value (default 'strict-origin-when-cross-origin')
     * - strictTransportSecurity: Strict-Transport-Security value (default '': no header)
     * - enabled: see Container::parseConfig()
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        if ($config['xssProtection']) {
            $this->addXssProtection($config['xssProtection']);
        }
        if ($config['frameOptions']) {
            $this->addFrameOptions($config['frameOptions']);
        }
        if ($config['contentTypeOptions']) {
            $this->addContentTypeOptions($config['contentTypeOptions']);
        }
        if ($config['strictTransportSecurity']) {
            $this->addStrictTransportSecurity($config['strictTransportSecurity']);
        }
        if ($config['refererPolicy']) {
            $this->addReferrerPolicy($config['refererPolicy']);
        }
    }

    /**
     * Add X-XSS-Protection header
     */
    public function addXssProtection(string $value = '1; mode=block'): static
    {
        $this->addDirective((new Header('X-XSS-Protection', $value))->withAlways());
        return $this;
    }

    /**
     * Add X-Frame-Options header
     */
    public function addFrameOptions(string $value = 'SAMEORIGIN', string $action = 'append'): static
    {
        $h = new Header('X-Frame-Options', $value, $action);
        $h->withAlways();
        $this->addDirective($h);
        return $this;
    }

    /**
     * Add X-Content-Type-Options header
     */
    public function addContentTypeOptions(string $value = 'nosniff'): static
    {
        $this->addDirective((new Header('X-Content-Type-Options', $value))->withAlways());
        return $this;
    }

    /**
     * Add Referrer-Policy header
     */
    public function addReferrerPolicy(string $value = 'strict-origin-when-cross-origin'): static
    {
        $this->addDirective((new Header('Referrer-Policy', $value, 'set'))->withAlways());
        return $this;
    }

    /**
     * Add Strict-Transport-Security header
     */
    public function addStrictTransportSecurity(string $value = ''): static
    {
        if ($value) {
            $quotedValue = (preg_match('/[\s;=]/', $value)) ? '"' . $value . '"' : $value;
            $h = new Header('Strict-Transport-Security', $quotedValue, 'set');
            $h->withAlways();
            $this->addDirective($h);
        }
        return $this;
    }
}
