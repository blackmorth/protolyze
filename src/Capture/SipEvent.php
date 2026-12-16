<?php

declare(strict_types=1);

namespace Protolyze\Capture;

use Protolyze\Sip\SipMessage;

/**
 * Un message SIP de la capture, numéroté dans l'ordre où il a été lu.
 */
final class SipEvent
{
    public function __construct(
        public readonly int $index, // à partir de 0
        public readonly CapturedMessage $captured,
        public readonly SipMessage $sip,
    ) {
    }

    /**
     * Ce qui permet de retrouver le message : son origine si la capture la donne, sinon son rang.
     */
    public function reference(): string
    {
        return $this->captured->origin ?? '#' . ($this->index + 1);
    }
}
