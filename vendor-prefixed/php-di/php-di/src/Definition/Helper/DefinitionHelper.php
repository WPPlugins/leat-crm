<?php
/**
 * @license MIT
 *
 * Modified by Leat using {@see https://github.com/BrianHenryIE/strauss}.
 */

declare(strict_types=1);

namespace Leat\Vendor\DI\Definition\Helper;

use Leat\Vendor\DI\Definition\Definition;

/**
 * Helps defining container entries.
 *
 * @author Matthieu Napoli <matthieu@mnapoli.fr>
 */
interface DefinitionHelper
{
    /**
     * @param string $entryName Container entry name
     */
    public function getDefinition(string $entryName) : Definition;
}
