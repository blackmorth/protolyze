<?php

declare(strict_types=1);

namespace Protolyze\Sip;

use UniversalMime\Model\Message;

/**
 * Les champs d'un message SIP qui servent à le rattacher à sa transaction et à son dialogue.
 * Le message complet reste disponible dans $message.
 */
final class SipMessage
{
    private function __construct(
        public readonly Message $message,
        public readonly ?string $method,     // requête seulement
        public readonly ?int $statusCode,    // réponse seulement
        public readonly ?string $reasonPhrase,
        public readonly string $callId,
        public readonly int $cseqNumber,
        public readonly string $cseqMethod,
        public readonly ?Via $topVia,
        public readonly NameAddress $from,
        public readonly NameAddress $to,
    ) {
    }

    /**
     * @throws InvalidSipMessage
     */
    public static function fromMessage(Message $message): self
    {
        $startLine = $message->startLine;
        if ($startLine?->protocol !== 'SIP') {
            throw new InvalidSipMessage('pas un message SIP');
        }
        $field = static function (string $name) use ($message): string {
            return $message->headers->get($name)->value ?? throw new InvalidSipMessage("champ {$name} absent");
        };
        if (preg_match('/^\s*(\d+)\s+(\S+)\s*$/', $field('CSeq'), $cseq) !== 1) {
            throw new InvalidSipMessage('champ CSeq illisible');
        }
        $via = $message->headers->get('Via');

        return new self(
            $message,
            $startLine->method !== null ? strtoupper($startLine->method) : null,
            $startLine->statusCode,
            $startLine->reasonPhrase,
            trim($field('Call-ID')),
            (int) $cseq[1],
            strtoupper($cseq[2]),
            $via !== null ? Via::parse(HeaderFields::splitList($via->value)[0] ?? '') : null,
            NameAddress::parse($field('From')),
            NameAddress::parse($field('To')),
        );
    }

    public function isRequest(): bool
    {
        return $this->method !== null;
    }

    /**
     * "INVITE", "180 Ringing"…
     */
    public function summary(): string
    {
        return $this->method ?? trim("{$this->statusCode} {$this->reasonPhrase}");
    }
}
