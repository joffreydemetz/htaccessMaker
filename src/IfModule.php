<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\HtaccessMaker;

use JDZ\HtaccessMaker\Container;

/** 
 * IfModule
 * 
 * This container is used to conditionally include directives
 * based on the presence of a specific Apache module.
 * 
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class IfModule extends Container
{
    protected ?string $tag = 'IfModule';
    protected string $module;
    protected bool $ignoreTag = true;

    /**
     * @param string $module The module identifier of the <IfModule> tag, e.g. "mod_rewrite.c".
     */
    public function __construct(string $module)
    {
        $this->module = $module;
    }

    /**
     * Render the directives without (true) or inside (false) the <IfModule> tag.
     */
    public function withIgnoreTag(bool $ignoreTag = true): self
    {
        $this->ignoreTag = $ignoreTag;
        return $this;
    }

    /**
     * Turn the <IfModule> tag on for this container and its nested containers.
     */
    public function ensureApacheCompatibility(): self
    {
        $this->ignoreTag = false;
        parent::ensureApacheCompatibility();

        return $this;
    }

    /**
     * The module name, rendered inside the opening <IfModule> tag.
     */
    public function attributes(): string
    {
        return ' ' . $this->module;
    }
}
