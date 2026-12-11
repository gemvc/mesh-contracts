<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Contracts\Node;

/**
 * A capability a node may exercise. Effective use requires installation, configuration, and authorization together.
 */
enum NodeCapability: string
{
    case Business = 'business';
    case Aggregator = 'aggregator';
    case Registry = 'registry';
    case Discovery = 'discovery';
    case SynchronousCommunication = 'synchronous_communication';
    case MessagePublish = 'message_publish';
    case MessageConsume = 'message_consume';
    case EventPublish = 'event_publish';
    case EventConsume = 'event_consume';
    case Synchronization = 'synchronization';
    case Documentation = 'documentation';
}
