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

    /**
     * "INVITE appel.log:12 2026-12-16 10:00:01.234+00:00" : méthode ou statut, référence, heure si connue.
     * Le fuseau est toujours écrit : un journal en heure locale et un autre en UTC ne se confondent pas.
     */
    public function describe(): string
    {
        $time = $this->captured->time?->format('Y-m-d H:i:s.vP');

        return $this->sip->summary() . ' ' . $this->reference() . ($time !== null ? " {$time}" : '');
    }
}
