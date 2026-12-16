<?php

declare(strict_types=1);

namespace Protolyze\Transaction;

use Protolyze\Sip\SipMessage;

/**
 * Identifiant d'une transaction, commun à la requête, à ses réponses et à ses retransmissions.
 *
 * RFC 3261 §17.2.3 : branche du Via du haut + sent-by + méthode, l'ACK d'une réponse d'échec rejoignant
 * son INVITE. Sans branche "z9hG4bK" (RFC 2543), on se rabat sur Call-ID, CSeq, tag From et sent-by.
 * Le CANCEL a la même branche que son INVITE mais forme sa propre transaction (§9.1).
 * Call-ID et numéro de CSeq, communs à tous les messages d'une transaction, s'ajoutent à la branche : un UA
 * qui réutilise ses branches d'un appel à l'autre ne mélange pas les transactions.
 */
final class TransactionKey
{
    private function __construct(public readonly string $value)
    {
    }

    public static function of(SipMessage $message): self
    {
        return self::withMethod($message, $message->method ?? $message->cseqMethod);
    }

    /**
     * Clé de la transaction INVITE visée par un CANCEL ou un ACK.
     */
    public static function ofInvite(SipMessage $message): self
    {
        return self::withMethod($message, 'INVITE');
    }

    private static function withMethod(SipMessage $message, string $method): self
    {
        $method = $method === 'ACK' ? 'INVITE' : $method;
        $via = $message->topVia;
        if ($via !== null && $via->hasRfc3261Branch()) {
            return new self(implode("\0", [$via->branch, $via->sentBy, $method, $message->callId, $message->cseqNumber]));
        }

        return new self(implode("\0", [
            $message->callId, $message->cseqNumber, $method, $message->from->tag, $via?->sentBy, $via?->branch,
        ]));
    }
}
