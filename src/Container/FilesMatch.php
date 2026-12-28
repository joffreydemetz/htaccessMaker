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
 * FilesMatch
 *
 * This container is used to match files based on a regular expression pattern.
 * It allows you to apply directives to specific file types or patterns
 * within your .htaccess configuration.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FilesMatch extends Container
{
    protected ?string $tag = 'FilesMatch';
    protected string $pattern = '';
    protected array $defaults = [
        'pattern' => '',
    ];

    /**
     * Render the <FilesMatch "pattern"> block, or '' while no pattern is set.
     */
    public function toString(bool $showComments = true, int $indent = 0): string
    {
        if (!$this->pattern) {
            return '';
        }

        return parent::toString($showComments, $indent);
    }

    /**
     * Merge the config like Container::parseConfig(), keeping the current pattern when the
     * config gives none.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>|false false when the config is empty, when the block is off
     * (the pattern is then cleared) or when there is no pattern.
     */
    protected function parseConfig(array $config): array|false
    {
        if (!$config) {
            $config['pattern'] = '';
            return false;
        }

        if (empty($config['pattern'])) {
            if ($this->pattern) {
                $config['pattern'] = $this->pattern;
            }
        }

        $config = parent::parseConfig($config);

        if (false === $config) {
            $this->pattern = '';
            return false;
        }

        if ($config && empty($config['pattern']) && !$this->pattern) {
            $this->pattern = '';
            return false;
        }

        return $config;
    }

    /**
     * Set the pattern of the block.
     *
     * Config keys:
     * - pattern: the regex of the <FilesMatch> tag, e.g. '\.(css|js)$'
     * - enabled: see Container::parseConfig()
     *
     * An empty config changes nothing; 'enabled' => false clears the pattern, so the block renders nothing.
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        if (false === ($config = $this->parseConfig($config))) {
            return;
        }

        $this->pattern = $config['pattern'];
    }

    /**
     * The pattern in double quotes, rendered inside the opening <FilesMatch> tag.
     */
    protected function attributes(): string
    {
        return ' "' . $this->pattern . '"';
    }
}
