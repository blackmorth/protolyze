<?php

declare(strict_types=1);

namespace Protolyze\Output;

use Protolyze\Analysis\Analysis;
use Protolyze\Capture\SipEvent;
use Protolyze\Dialog\Dialog;
use Protolyze\Finding\FindingDetector;
use Protolyze\Transaction\Transaction;

/**
 * Rapport lisible en terminal : chaque appel avec ses dialogues et ses transactions, puis les constats.
 */
final class TextReport
{
    public static function render(Analysis $analysis): string
    {
        $lines = [\sprintf(
            'Capture : %d message(s) SIP, %d transaction(s), %d dialogue(s), %d message(s) ignoré(s)',
            \count($analysis->events),
            \count($analysis->transactions),
            \count($analysis->dialogs),
            \count($analysis->ignored),
        )];

        foreach ($analysis->callIds() as $callId) {
            $lines[] = '';
            $lines[] = "Call-ID {$callId}";
            foreach ($analysis->dialogs as $dialog) {
                if ($dialog->callId === $callId) {
                    $lines[] = '  ' . self::dialog($dialog);
                }
            }
            foreach ($analysis->transactions as $transaction) {
                if ($transaction->callId() === $callId) {
                    $lines[] = '  ' . self::transaction($transaction);
                }
            }
        }

        $findings = $analysis->findings();
        $lines[] = '';
        $lines[] = 'Constats (' . \count($findings) . ')';
        foreach ($findings as $finding) {
            $lines[] = "  [{$finding->kind->value}] {$finding->callId} : {$finding->description}";
        }
        foreach ($analysis->ignored as $ignored) {
            $lines[] = '  [ignoré] ' . ($ignored->captured->origin ?? '?') . " : {$ignored->reason}";
        }

        return implode("\n", $lines) . "\n";
    }

    private static function dialog(Dialog $dialog): string
    {
        $end = $dialog->end();

        return "dialogue {$dialog->callerTag} / {$dialog->calleeTag} : {$dialog->state()->value}"
            . ($dialog->startedBeforeCapture() ? ', commencé avant la capture' : '')
            . ($end !== null ? ', fin par ' . FindingDetector::describe($end) : '');
    }

    private static function transaction(Transaction $transaction): string
    {
        $responses = array_map(
            static fn (SipEvent $event): string => $event->sip->summary() . ' ' . $event->reference(),
            [...$transaction->provisionalResponses(), ...$transaction->finalResponses()]
        );
        $line = FindingDetector::describe($transaction->request) . ' -> ' . ($responses === [] ? '(rien)' : implode(', ', $responses));
        $extras = array_filter([
            'CANCEL' => $transaction->cancel()?->reference(),
            'ACK' => $transaction->ack()?->reference(),
            'retransmissions' => $transaction->retransmissions() === [] ? null : (string) \count($transaction->retransmissions()),
        ]);
        foreach ($extras as $name => $value) {
            $line .= " ; {$name} {$value}";
        }

        return $line;
    }
}
