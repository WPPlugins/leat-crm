<?php
/**
 * @license MIT
 *
 * Modified by Leat using {@see https://github.com/BrianHenryIE/strauss}.
 */

declare(strict_types=1);

namespace Leat\Vendor\DI\Definition\Resolver;

use Leat\Vendor\DI\Definition\Definition;
use Leat\Vendor\DI\Definition\InstanceDefinition;
use Leat\Vendor\DI\DependencyException;
use Leat\Vendor\Psr\Container\NotFoundExceptionInterface;

/**
 * Injects dependencies on an existing instance.
 *
 * @since 5.0
 * @author Matthieu Napoli <matthieu@mnapoli.fr>
 */
class InstanceInjector extends ObjectCreator
{
    /**
     * Injects dependencies on an existing instance.
     *
     * @param InstanceDefinition $definition
     */
    public function resolve(Definition $definition, array $parameters = [])
    {
        try {
            $this->injectMethodsAndProperties($definition->getInstance(), $definition->getObjectDefinition());
        } catch (NotFoundExceptionInterface $e) {
            $message = sprintf(
                'Error while injecting dependencies into %s: %s',
                get_class($definition->getInstance()),
                $e->getMessage()
            );

            throw new DependencyException($message, 0, $e);
        }

        return $definition;
    }

    public function isResolvable(Definition $definition, array $parameters = []) : bool
    {
        return true;
    }
}
