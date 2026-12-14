<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

/**
 * Assemble already-verified service documents into a collection of separate specifications.
 * This does not merge OpenAPI paths, operation ids, or security declarations.
 * Input that failed signature checks must not be passed here.
 */
interface DocumentationFederation
{
    /** @param list<ServiceDocument> $documents */
    public function federate(array $documents): FederatedDocument;
}
