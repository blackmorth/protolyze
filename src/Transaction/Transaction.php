<?php

declare(strict_types=1);

namespace Protolyze\Transaction;

use Protolyze\Capture\SipEvent;

/**
 * Une requête et tout ce qui lui répond sur un même saut (RFC 3261 §17). Un proxy en route crée une
 * transaction par saut : la capture d'un appel à travers un proxy en compte donc plusieurs.
 */
final class Transaction
{
    /** @var list<SipEvent> */
    private array $provisionalResponses = [];
    /** @var list<SipEvent> plusieurs en cas de fourche (une par tag To) */
    private array $finalResponses = [];
    /** @var list<SipEvent> */
    private array $retransmissions = [];
    private ?SipEvent $ack = null;
    private ?SipEvent $cancel = null;

    public function __construct(
        public readonly TransactionKey $key,
        public readonly SipEvent $request,
    ) {
    }

    public function method(): string
    {
        return $this->request->sip->method ?? $this->request->sip->cseqMethod;
    }

    public function callId(): string
    {
        return $this->request->sip->callId;
    }

    /**
     * Requête hors dialogue (sans tag To) : un INVITE initial, un REGISTER, un OPTIONS…
     */
    public function isOutOfDialog(): bool
    {
        return $this->request->sip->to->tag === null;
    }

    /** @return list<SipEvent> */
    public function provisionalResponses(): array
    {
        return $this->provisionalResponses;
    }

    /** @return list<SipEvent> */
    public function finalResponses(): array
    {
        return $this->finalResponses;
    }

    /** @return list<SipEvent> réponses 2xx, une par branche de fourche */
    public function successResponses(): array
    {
        return array_values(array_filter(
            $this->finalResponses,
            static fn (SipEvent $response): bool => $response->sip->statusCode < 300
        ));
    }

    /** @return list<SipEvent> requête ou réponses vues plusieurs fois */
    public function retransmissions(): array
    {
        return $this->retransmissions;
    }

    /**
     * ACK d'une réponse d'échec à un INVITE : il fait partie de la transaction (§17.1.1.3). L'ACK d'un 2xx,
     * lui, est une transaction à part, rattachée au dialogue.
     */
    public function ack(): ?SipEvent
    {
        return $this->ack;
    }

    public function cancel(): ?SipEvent
    {
        return $this->cancel;
    }

    /**
     * Toutes les étapes, dans l'ordre de la capture.
     *
     * @return list<SipEvent>
     */
    public function events(): array
    {
        $events = [$this->request, ...$this->provisionalResponses, ...$this->finalResponses, ...$this->retransmissions];
        if ($this->ack !== null) {
            $events[] = $this->ack;
        }
        usort($events, static fn (SipEvent $a, SipEvent $b): int => $a->index <=> $b->index);

        return $events;
    }

    /** @internal Analyzer */
    public function recordRetransmission(SipEvent $event): void
    {
        $this->retransmissions[] = $event;
    }

    /**
     * Range la réponse. Même code et même tag To qu'une réponse déjà vue : c'est une retransmission.
     *
     * @internal Analyzer
     *
     * @return bool true si la réponse est nouvelle
     */
    public function recordResponse(SipEvent $response): bool
    {
        foreach ([...$this->provisionalResponses, ...$this->finalResponses] as $known) {
            if ($known->sip->statusCode === $response->sip->statusCode && $known->sip->to->tag === $response->sip->to->tag) {
                $this->retransmissions[] = $response;

                return false;
            }
        }
        if ($response->sip->statusCode < 200) {
            $this->provisionalResponses[] = $response;
        } else {
            $this->finalResponses[] = $response;
        }

        return true;
    }

    /** @internal Analyzer */
    public function recordAck(SipEvent $ack): void
    {
        if ($this->ack !== null) {
            $this->retransmissions[] = $ack;

            return;
        }
        $this->ack = $ack;
    }

    /** @internal Analyzer */
    public function recordCancel(SipEvent $cancel): void
    {
        $this->cancel ??= $cancel;
    }
}
