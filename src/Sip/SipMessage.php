<?php

declare(strict_types=1);

namespace Protolyze\Sip;

use UniversalMime\Model\Message;

/**
 * Les champs d'un message SIP qui servent à le rattacher à sa transaction et à son dialogue.
 * Le message lui-même n'est pas gardé : une capture de plusieurs Go doit tenir en mémoire.
 */
final class SipMessage
{
    private function __construct(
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
     * @param ?FieldPool $pool partage les valeurs répétées entre les messages d'une même analyse
     *
     * @throws InvalidSipMessage
     */
    public static function fromMessage(Message $message, ?FieldPool $pool = null): self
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
        $pool ??= new FieldPool();
        $via = $message->headers->get('Via');

        return new self(
            $startLine->method !== null ? $pool->string(strtoupper($startLine->method)) : null,
            $startLine->statusCode,
            $startLine->reasonPhrase !== null ? $pool->string($startLine->reasonPhrase) : null,
            $pool->string(trim($field('Call-ID'))),
            (int) $cseq[1],
            $pool->string(strtoupper($cseq[2])),
            $via !== null ? $pool->via(HeaderFields::splitList($via->value)[0] ?? '') : null,
            $pool->address($field('From')),
            $pool->address($field('To')),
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
