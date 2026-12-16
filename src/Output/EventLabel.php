<?php

declare(strict_types=1);

namespace Protolyze\Output;

use Protolyze\Capture\SipEvent;

/**
 * Qui envoie et qui reçoit un message. La capture le dit quand elle a les adresses ; sinon on prend les AOR
 * de From et de To, que la réponse parcourt dans l'autre sens.
 *
 * @internal
 */
final class EventLabel
{
    /**
     * @return array{0:string, 1:string} [émetteur, destinataire]
     */
    public static function endpoints(SipEvent $event): array
    {
        $from = $event->sip->from->addressOfRecord();
        $to = $event->sip->to->addressOfRecord();
        [$sender, $receiver] = $event->sip->isRequest() ? [$from, $to] : [$to, $from];

        return [$event->captured->source ?? $sender, $event->captured->destination ?? $receiver];
    }

    /**
     * @return array<string, int|string>
     */
    public static function toArray(SipEvent $event): array
    {
        return array_filter([
            'index' => $event->index,
            'reference' => $event->reference(),
            'summary' => $event->sip->summary(),
            'cseq' => "{$event->sip->cseqNumber} {$event->sip->cseqMethod}",
            'time' => $event->captured->time?->format('Y-m-d\TH:i:s.vP'),
            'source' => $event->captured->source,
            'destination' => $event->captured->destination,
        ], static fn (int|string|null $value): bool => $value !== null);
    }
}
