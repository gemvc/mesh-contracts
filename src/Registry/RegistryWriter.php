<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Registry;

use Gemvc\Mesh\Contracts\Exception\MembershipRejected;
use Gemvc\Mesh\Contracts\Identity\InstanceId;
use Gemvc\Mesh\Contracts\Identity\Revision;
use Gemvc\Mesh\Contracts\Security\Signature;
use Gemvc\Mesh\Contracts\Security\SignedDocument;

/**
 * Mutations a registry capability accepts. Each document is signed. Private keys are not parameters.
 *
 * Consumers: joining nodes and the registry capability.
 * Implementations: one storage engine per deployment. A lower revision must not overwrite a higher one.
 *
 * @throws MembershipRejected when the signature or membership is refused
 */
interface RegistryWriter
{
    public function registerService(SignedDocument $definition): Revision;

    public function registerInstance(SignedDocument $instance): Revision;

    public function renewInstance(SignedDocument $instance): Revision;

    public function removeInstance(InstanceId $instanceId, Signature $authorization): Revision;
}
