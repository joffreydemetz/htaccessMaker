<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\HtaccessMaker;

/**
 * Directive class for representing a directive in .htaccess files.
 * This class serves as a base for all directives, providing common functionality
 * such as setting the directive name, controlling comment visibility,
 * and generating a string representation of the directive.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Directive
{
    protected string $name = '';
    protected bool $forceComment = false;

    /**
     * Set the directive name, the first word of the rendered line.
     */
    public function setName(string $name = ''): static
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Render the directive as a "# " comment line (it is then kept even when comments are off).
     */
    public function setForceComment(bool $forceComment = true): static
    {
        $this->forceComment = $forceComment;
        return $this;
    }

    /**
     * Render the "Name value" line, indented by two spaces per level and prefixed
     * with "# " when the comment is forced.
     *
     * @return string The line, or '' when both the name and the value are empty.
     */
    public function toString(bool $showComments = true, int $indent = 0): string
    {
        $value = $this->value();

        if (!$this->name && !$value) {
            return '';
        }

        $indentStr = str_repeat('  ', $indent);

        if ($this->forceComment) {
            return $indentStr . '# ' . $this->name . ' ' . $value;
        }

        return $indentStr . $this->name . ' ' . $value;
    }

    /**
     * The arguments of the directive, rendered after its name ('' in this base class).
     */
    protected function value(): string
    {
        return '';
    }
}
