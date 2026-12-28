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
 * A blank line between directives: it renders as nothing and the HtAccess file
 * or container it sits in outputs an empty line for it.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class EmptyLine extends Directive {}
