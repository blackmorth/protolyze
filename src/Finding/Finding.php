<?php

declare(strict_types=1);

namespace Protolyze\Finding;

use Protolyze\Capture\SipEvent;

final class Finding
{
    /**
     * @param list<SipEvent> $events messages qui fondent le constat, le premier en tête
     */
    public function __construct(
        public readonly FindingKind $kind,
        public readonly string $callId,
        public readonly string $description,
        public readonly array $events,
    ) {
    }
}
