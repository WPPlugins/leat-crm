<?php
/**
 * @license MIT
 *
 * Modified by Leat using {@see https://github.com/BrianHenryIE/strauss}.
 */

namespace Leat\Vendor\Laravel\SerializableClosure\Contracts;

interface Signer
{
    /**
     * Sign the given serializable.
     *
     * @param  string  $serializable
     * @return array
     */
    public function sign($serializable);

    /**
     * Verify the given signature.
     *
     * @param  array  $signature
     * @return bool
     */
    public function verify($signature);
}
