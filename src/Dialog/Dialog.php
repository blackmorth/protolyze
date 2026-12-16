<?php

declare(strict_types=1);

namespace Protolyze\Dialog;

use Protolyze\Capture\SipEvent;
use Protolyze\Transaction\Transaction;

/**
 * Un dialogue INVITE (RFC 3261 §12) : l'appel entre deux tags, de sa création à son BYE.
 * Un INVITE fourché donne un dialogue par tag de l'appelé.
 */
final class Dialog
{
    private DialogState $state;
    /** @var list<Transaction> */
    private array $transactions = [];
    /** @var array<string, SipEvent> ACK des 2xx, par CSeq de l'INVITE acquitté et par saut (sent-by du Via) */
    private array $acks = [];
    private ?SipEvent $end = null;
    /** @var list<SipEvent> requêtes vues après la fin du dialogue */
    private array $requestsAfterEnd = [];

    /**
     * @param ?Transaction $creatingInvite null si la capture commence en cours de dialogue
     */
    public function __construct(
        public readonly DialogKey $key,
        public readonly string $callId,
        public readonly string $callerTag,
        public readonly string $calleeTag,
        public readonly ?Transaction $creatingInvite,
    ) {
        $this->state = $creatingInvite === null ? DialogState::Confirmed : DialogState::Early;
    }

    public function state(): DialogState
    {
        return $this->state;
    }

    public function startedBeforeCapture(): bool
    {
        return $this->creatingInvite === null;
    }

    /**
     * Transactions du dialogue, INVITE de création compris (un par saut capturé).
     *
     * @return list<Transaction>
     */
    public function transactions(): array
    {
        return $this->transactions;
    }

    /**
     * ACK d'un 2xx. Il traverse les proxys saut par saut avec une nouvelle branche : on le retrouve par le
     * numéro de CSeq et par l'élément qui l'envoie, celui-là même que le Via du 2xx désigne.
     */
    public function ackFor(SipEvent $success): ?SipEvent
    {
        return $this->acks[self::ackSlot($success)] ?? null;
    }

    /**
     * Message qui a terminé le dialogue : réponse finale au BYE, ou réponse d'échec à l'INVITE.
     */
    public function end(): ?SipEvent
    {
        return $this->end;
    }

    /** @return list<SipEvent> */
    public function requestsAfterEnd(): array
    {
        return $this->requestsAfterEnd;
    }

    /** @internal Analyzer */
    public function addTransaction(Transaction $transaction): void
    {
        if (!\in_array($transaction, $this->transactions, true)) {
            $this->transactions[] = $transaction;
        }
        if ($this->state === DialogState::Terminated) {
            $this->requestsAfterEnd[] = $transaction->request;
        }
    }

    /** @internal Analyzer */
    public function recordAck(SipEvent $ack): void
    {
        $this->acks[self::ackSlot($ack)] ??= $ack;
    }

    private static function ackSlot(SipEvent $event): string
    {
        return $event->sip->cseqNumber . "\0" . $event->sip->topVia?->sentBy;
    }

    /** @internal Analyzer */
    public function confirm(): void
    {
        if ($this->state === DialogState::Early) {
            $this->state = DialogState::Confirmed;
        }
    }

    /** @internal Analyzer */
    public function terminate(SipEvent $end): void
    {
        if ($this->state !== DialogState::Terminated) {
            $this->state = DialogState::Terminated;
            $this->end = $end;
        }
    }
}
