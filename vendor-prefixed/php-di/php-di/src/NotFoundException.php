<?php
/**
 * @license MIT
 *
 * Modified by Leat using {@see https://github.com/BrianHenryIE/strauss}.
 */

declare(strict_types=1);

namespace Leat\Vendor\DI;

use Leat\Vendor\Psr\Container\NotFoundExceptionInterface;

/**
 * Exception thrown when a class or a value is not found in the container.
 */
class NotFoundException extends \Exception implements NotFoundExceptionInterface
{
}
