<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker\Directive;

use JDZ\HtaccessMaker\Directive;

/**
 * ExpiresByType directive for setting expiration times for specific MIME types in .htaccess files.
 * This directive allows you to specify how long resources of a certain type should be cached by the
 * browser or proxy, helping to improve performance and reduce server load.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ExpiresByType extends Directive
{
    protected string $name = 'ExpiresByType';
    private string $type;
    private string $expires;

    /**
     * @param string $type The MIME type, e.g. "text/css".
     * @param string $expires The expiry rule, e.g. "access plus 1 month".
     */
    public function __construct(string $type, string $expires)
    {
        $this->type = $type;
        $this->expires = $expires;
    }

    /**
     * Render 'type "expires"'.
     */
    public function value(): string
    {
        return $this->type . ' "' . $this->expires . '"';
    }
}
