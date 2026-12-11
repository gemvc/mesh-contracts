<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Node;

use Gemvc\Mesh\Contracts\Exception\InvalidContractException;

/**
 * Capabilities a node may actually use.
 * The set is the intersection of installed modules, enabled configuration, and authorized membership.
 * Configuration without authorization produces an empty contribution.
 */
final readonly class CapabilitySet
{
    /** @param list<NodeCapability> $capabilities */
    private function __construct(public array $capabilities)
    {
    }

    /**
     * Network-authorized capabilities only. This is not the effective set.
     * An empty list grants nothing. Duplicates are rejected.
     *
     * @param list<NodeCapability> $capabilities
     */
    public static function authorized(array $capabilities): self
    {
        $unique = [];
        foreach ($capabilities as $capability) {
            if (in_array($capability, $unique, true)) {
                throw new InvalidContractException('Authorized capabilities must not contain duplicates.');
            }
            $unique[] = $capability;
        }

        return new self($unique);
    }

    /**
     * @param list<NodeCapability> $installed
     * @param list<NodeCapability> $enabled
     * @param list<NodeCapability> $authorized
     */
    public static function effective(array $installed, array $enabled, array $authorized): self
    {
        $allowed = [];
        foreach (NodeCapability::cases() as $capability) {
            if (
                in_array($capability, $installed, true)
                && in_array($capability, $enabled, true)
                && in_array($capability, $authorized, true)
            ) {
                $allowed[] = $capability;
            }
        }

        return new self($allowed);
    }

    public function allows(NodeCapability $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }
}
