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
 * ErrorDocument directive for handling error responses in .htaccess files.
 * This directive allows you to specify custom error pages for different HTTP status codes.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ErrorDocument extends Directive
{
    protected string $name = 'ErrorDocument';

    private int $code;
    private ?string $value = null;

    /**
     * @param int $code The HTTP status code.
     * @param string|null $value The page URL or message shown for that status.
     */
    public function __construct(int $code, ?string $value = null)
    {
        $this->code = $code;
        $this->value = $value;
    }

    /**
     * Render "code value".
     */
    protected function value(): string
    {
        if (null === $this->value || '' === $this->value) {
            return (string) $this->code;
        }

        return $this->code . ' ' . $this->value;
    }
}
