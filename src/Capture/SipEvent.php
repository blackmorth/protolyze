<?php

declare(strict_types=1);

namespace Protolyze\Capture;

use Protolyze\Sip\SipMessage;

/**
 * Un message SIP de la capture, numéroté dans l'ordre où il a été lu. Il ne garde que les champs utiles à
 * l'analyse et de quoi relire le message (origin) : garder le message entier coûtait ~6 Ko par message.
 */
final class SipEvent
{
    public function __construct(
        public readonly int $index, // à partir de 0
        public readonly SipMessage $sip,
        public readonly ?\DateTimeImmutable $time = null,
        public readonly ?string $source = null,
        public readonly ?string $destination = null,
        public readonly ?string $origin = null,
    ) {
    }

    /**
     * Ce qui permet de retrouver le message : son origine si la capture la donne, sinon son rang.
     */
    public function reference(): string
    {
        return $this->origin ?? '#' . ($this->index + 1);
    }

    /**
     * "INVITE appel.log:12 2026-12-16 10:00:01.234+00:00" : méthode ou statut, référence, heure si connue.
     * Le fuseau est toujours écrit : un journal en heure locale et un autre en UTC ne se confondent pas.
     */
    public function describe(): string
    {
        $time = $this->time?->format('Y-m-d H:i:s.vP');

        return $this->sip->summary() . ' ' . $this->reference() . ($time !== null ? " {$time}" : '');
    }
}
