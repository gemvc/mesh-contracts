<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Manifest\EndpointDescriptor;

/** JSON Schema for one published endpoint, taken from the descriptor's schema text. */
interface SchemaSource
{
    public function inputSchema(EndpointDescriptor $endpoint): SchemaDocument;

    public function outputSchema(EndpointDescriptor $endpoint): SchemaDocument;
}
