<?php
/**
 * @license MIT
 *
 * Modified by Leat using {@see https://github.com/BrianHenryIE/strauss}.
 */

declare(strict_types=1);

namespace Leat\Vendor\DI\Compiler;

use Leat\Vendor\DI\Factory\RequestedEntry;

/**
 * @author Matthieu Napoli <matthieu@mnapoli.fr>
 */
class RequestedEntryHolder implements RequestedEntry
{
    /**
     * @var string
     */
    private $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName() : string
    {
        return $this->name;
    }
}
