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

/**
 * LimitExcept
 *
 * This container is used to limit access to specific HTTP methods
 * for a directory or file in an .htaccess configuration.
 * It allows you to specify which HTTP methods are allowed or denied.
 *
 * @see https://httpd.apache.org/docs/current/mod/core.html#limitexcept
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class LimitExcept extends Container
{
    protected ?string $tag = 'LimitExcept';
    protected array $authMethods = [];
    protected array $defaults = [
        'authMethods' => [],
    ];

    /**
     * Render the <LimitExcept METHOD ...> block, or '' while no method is set.
     */
    public function toString(bool $showComments = true, int $indent = 0): string
    {
        if (!$this->authMethods) {
            return '';
        }

        return parent::toString($showComments, $indent);
    }

    /**
     * Set the HTTP methods of the block.
     *
     * Config keys:
     * - authMethods: the HTTP methods left out of the limit, e.g. ['GET', 'POST']
     * - enabled: see Container::parseConfig()
     *
     * A config without authMethods keeps the current ones.
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        if ($config['authMethods']) {
            $this->authMethods = array_values(array_unique($config['authMethods']));
        }
    }

    /**
     * The HTTP methods, space-separated, rendered inside the opening <LimitExcept> tag.
     */
    public function attributes(): string
    {
        return ' ' . implode(' ', $this->authMethods);
    }
}
