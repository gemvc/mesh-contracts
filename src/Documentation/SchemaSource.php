<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

/**
 * Loads one schema document by its unparsed reference.
 * The document media type says whether that document is JSON Schema or OpenAPI JSON.
 * A reference is not required to name a JSON document.
 */
interface SchemaSource
{
    public function load(string $schemaRef): SchemaDocument;
}
