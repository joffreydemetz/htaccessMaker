<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\HtaccessMaker;

use JDZ\HtaccessMaker\IfModule;

/**
 * Container class for managing directives and nested containers in .htaccess files.
 * This class allows you to create a structured representation of .htaccess files,
 * making it easier to generate and manipulate .htaccess configurations programmatically.
 * It supports adding directives, nested containers, and controlling the visibility of comments.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Container
{
    protected ?string $tag = null;
    protected bool $ignoreTag = false;
    protected array $directives = [];
    protected array $defaults = [];

    /** Set by process(['enabled' => false]): the container renders nothing, its constructor's directives included. */
    private bool $disabled = false;

    /**
     * Append a directive, a nested container or a raw line (rendered as is, indented) to the container.
     */
    public function addDirective(Directive|Container|string $directive): self
    {
        $this->directives[] = $directive;
        return $this;
    }

    /**
     * Turn on the <IfModule> tags of the nested containers (the IfModule subclass turns its own on).
     */
    public function ensureApacheCompatibility(): self
    {
        foreach ($this->directives as $directive) {
            if ($directive instanceof Container) {
                $directive->ensureApacheCompatibility();
            }
        }

        return $this;
    }

    /**
     * Add the directives a config asks for. This base version only reads the "enabled" key
     * (see parseConfig()); the subclasses read their own keys.
     *
     * @param array<string, mixed> $config
     */
    public function process(array $config = []): void
    {
        $config = $this->parseConfig($config);

        if (false === $config) {
            return;
        }
    }

    /**
     * Convert the container and its directives to a string representation.
     * A container is prefixed and followed by a new line.
     */
    public function toString(bool $showComments = true, int $indent = 0): string
    {
        if ($this->disabled) {
            return '';
        }

        $tag = $this->tag && false === $this->ignoreTag ? $this->tag : null;

        $isFirstDirective = true;
        $containerDirectives = '';
        foreach ($this->directives as $directive) {
            // an EmptyLine renders as nothing: it is a blank line between directives (it used to be skipped)
            if ($directive instanceof EmptyLine) {
                if (!$isFirstDirective) {
                    $containerDirectives .= "\n";
                }
                continue;
            }

            $directiveString = $this->directiveToString($directive, $showComments, $tag ? $indent + 1 : $indent);

            if (!$directiveString || empty(trim($directiveString))) {
                continue;
            }

            // Add a new line before the directive if it's not the first one
            if (!$isFirstDirective) {
                $containerDirectives .= "\n";
            }

            $containerDirectives .= $directiveString;
            $isFirstDirective = false;
        }

        if (!$containerDirectives || empty(trim($containerDirectives))) {
            return '';
        }

        $indentStr = str_repeat('  ', $indent);

        $str = '';

        if ($tag) {
            $str .= $indentStr . '<' . $tag . $this->attributes() . '>' . "\n";
        }

        $str .= $containerDirectives . "\n";

        if ($tag) {
            $str .= $indentStr . '</' . $tag . '>' . "\n";
        }

        if ('' === trim($str)) {
            return '';
        }

        return $str . "\n";
    }

    /**
     * Merge a config over the "enabled" flag and the $defaults of the container.
     *
     * An empty config leaves the container off; any non-empty config turns it on
     * unless it holds 'enabled' => false.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>|false The merged config, or false when the container is off.
     */
    protected function parseConfig(array $config): array|false
    {
        // only an explicit enabled => false silences the container: an empty config keeps what the constructor added
        $this->disabled = array_key_exists('enabled', $config) && !$config['enabled'];

        // a config turns the module on, unless it says enabled => false itself (that used to render the defaults)
        if (!empty($config) && !array_key_exists('enabled', $config)) {
            $config['enabled'] = true;
        }

        $config = array_merge([
            'enabled' => false,
        ], $config);

        $config = array_merge($this->defaults, $config);

        if (!$config['enabled']) {
            return false;
        }

        return $config;
    }

    /**
     * The attributes rendered inside the opening tag, after the tag name ('' here).
     */
    protected function attributes(): string
    {
        return '';
    }

    /**
     * Render one entry at the given indentation level: a raw line indented as is
     * (dropped when it is a "#" comment and comments are off), others through their toString().
     */
    private function directiveToString(Directive|Container|string $directive, bool $showComments, int $indent): string
    {
        if (is_string($directive)) {
            if (!$showComments && str_starts_with(trim($directive), '#')) {
                return '';
            }
            return str_repeat('  ', $indent) . $directive;
        }

        return $directive->toString($showComments, $indent);
    }
}
