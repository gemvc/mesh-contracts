<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Transport;

use Gemvc\Mesh\Contracts\Exception\NoSuitableInstanceException;
use Gemvc\Mesh\Contracts\Exception\RouteNotRegisteredException;
use Gemvc\Mesh\Contracts\Exception\TransportException;

/**
 * Synchronous request/response. One attempt. Non-idempotent routes are not retried by the contract.
 *
 * Consumers: business services and the aggregator capability.
 * Implementations: an HTTP adapter over an existing client. RabbitMQ and Kafka are not implementations.
 *
 * @throws TransportException when the peer produces no HTTP response
 * @throws NoSuitableInstanceException
 * @throws RouteNotRegisteredException
 */
interface SynchronousInvoker
{
    public function invoke(InvocationRequest $request): InvocationResponse;
}
