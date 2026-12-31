<?php

declare(strict_types=1);

namespace Nip\Records\Symfony\HttpKernel;

/**
 * Says how a controller argument is loaded from the route, as MapEntity does for Doctrine.
 */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
class MapRecord
{
    /**
     * @param string|null                $id      the route parameter with the primary key
     * @param array<string, string>|null $mapping route parameters and the fields that they are compared with
     * @param string|null                $manager the class of the record manager, when it is not the usual one
     * @param string|null                $message the message of the 404 error
     */
    public function __construct(
        public ?string $id = null,
        public ?array $mapping = null,
        public ?string $manager = null,
        public ?string $message = null
    ) {
    }
}
