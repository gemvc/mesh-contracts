<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Identity\ServiceId;

/**
 * Supplies one service's OpenAPI document from local source metadata.
 *
 * Consumers: documentation capability.
 * Implementations: an adapter over `gemvc/documentation` OpenAPI export, limited to an explicit publication scope.
 * The result is one service document, not a merged catalog.
 *
 * @throws RouteNotRegisteredException when the service publishes nothing
 */
interface DocumentationSource
{
    public function document(ServiceId $serviceId): ServiceDocument;
}
