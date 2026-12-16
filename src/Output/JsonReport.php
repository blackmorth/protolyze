<?php

declare(strict_types=1);

namespace Protolyze\Output;

use Protolyze\Analysis\Analysis;
use Protolyze\Analysis\IgnoredMessage;
use Protolyze\Capture\SipEvent;
use Protolyze\Dialog\Dialog;
use Protolyze\Finding\Finding;
use Protolyze\Transaction\Transaction;

/**
 * L'analyse en JSON, pour un autre outil. Les messages y sont désignés par leur index et leur référence.
 */
final class JsonReport
{
    public static function render(Analysis $analysis): string
    {
        return json_encode(self::toArray($analysis), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR) . "\n";
    }

    /**
     * @return array<string, mixed>
     */
    public static function toArray(Analysis $analysis): array
    {
        return [
            'transactions' => array_map(static fn (Transaction $transaction): array => array_filter([
                'callId' => $transaction->callId(),
                'method' => $transaction->method(),
                'request' => EventLabel::toArray($transaction->request),
                'provisionalResponses' => self::events($transaction->provisionalResponses()),
                'finalResponses' => self::events($transaction->finalResponses()),
                'cancel' => self::optional($transaction->cancel()),
                'ack' => self::optional($transaction->ack()),
                'retransmissions' => self::events($transaction->retransmissions()),
            ], static fn (mixed $value): bool => $value !== null), $analysis->transactions),
            'dialogs' => array_map(static fn (Dialog $dialog): array => array_filter([
                'callId' => $dialog->callId,
                'callerTag' => $dialog->callerTag,
                'calleeTag' => $dialog->calleeTag,
                'state' => $dialog->state()->value,
                'startedBeforeCapture' => $dialog->startedBeforeCapture(),
                'end' => self::optional($dialog->end()),
            ], static fn (mixed $value): bool => $value !== null), $analysis->dialogs),
            'findings' => array_map(static fn (Finding $finding): array => [
                'kind' => $finding->kind->value,
                'callId' => $finding->callId,
                'description' => $finding->description,
                'events' => self::events($finding->events),
            ], $analysis->findings()),
            'ignored' => array_map(static fn (IgnoredMessage $ignored): array => [
                'origin' => $ignored->captured->origin,
                'reason' => $ignored->reason,
            ], $analysis->ignored),
        ];
    }

    /**
     * @param list<SipEvent> $events
     *
     * @return list<array<string, int|string>>
     */
    private static function events(array $events): array
    {
        return array_map(EventLabel::toArray(...), $events);
    }

    /**
     * @return ?array<string, int|string>
     */
    private static function optional(?SipEvent $event): ?array
    {
        return $event !== null ? EventLabel::toArray($event) : null;
    }
}
