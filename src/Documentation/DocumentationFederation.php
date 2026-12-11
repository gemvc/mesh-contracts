<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

/**
 * Merge already-verified service documents. Input that failed signature checks must not be passed here.
 */
interface DocumentationFederation
{
    /** @param list<ServiceDocument> $documents */
    public function federate(array $documents): FederatedDocument;
}
