<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Documentation;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Descriptors already limited to one verified identity and organization scope.
 * This object does not store that organization. An empty list means no service in
 * the scope has published a descriptor. One service id appears at most once.
 * The list is checked at runtime. A PHPDoc annotation is not the check.
 */
final readonly class DocumentationDescriptorSet
{
    /** @var list<DocumentationDescriptor> */
    public array $descriptors;

    /** @param array<mixed> $descriptors */
    public function __construct(array $descriptors)
    {
        if (!array_is_list($descriptors)) {
            throw new InvalidContractException('Documentation descriptors must be a list.');
        }
        $validated = [];
        $seen = [];
        foreach ($descriptors as $descriptor) {
            if (!$descriptor instanceof DocumentationDescriptor) {
                throw new InvalidContractException('A documentation descriptor list may contain only descriptors.');
            }
            $serviceId = $descriptor->serviceId->value;
            if (isset($seen[$serviceId])) {
                throw new InvalidContractException('One documentation descriptor is active per service id in this scope.');
            }
            $seen[$serviceId] = true;
            $validated[] = $descriptor;
        }
        $this->descriptors = $validated;
    }
}
