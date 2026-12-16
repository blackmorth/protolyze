<?php

declare(strict_types=1);

namespace Protolyze\Finding;

use Protolyze\Analysis\Analysis;
use Protolyze\Capture\SipEvent;
use Protolyze\Dialog\Dialog;
use Protolyze\Dialog\DialogKey;
use Protolyze\Dialog\DialogState;
use Protolyze\Transaction\Transaction;

/**
 * Relève les faits d'une analyse terminée. « Absent » veut dire absent de la capture jusqu'à sa fin.
 *
 * @internal Analysis::findings()
 */
final class FindingDetector
{
    /**
     * @return list<Finding> triés par premier message
     */
    public static function detect(Analysis $analysis): array
    {
        $dialogs = [];
        foreach ($analysis->dialogs as $dialog) {
            $dialogs[$dialog->key->value] = $dialog;
        }
        $findings = [];
        foreach ($analysis->transactions as $transaction) {
            array_push($findings, ...self::transactionFindings($transaction, $dialogs));
        }
        foreach ($analysis->dialogs as $dialog) {
            $transactions = $dialog->transactions();
            if ($dialog->state() === DialogState::Confirmed && $transactions !== []) {
                $start = $transactions[0]->request;
                $last = $transactions[\count($transactions) - 1]->request;
                $findings[] = new Finding(
                    FindingKind::DialogNotTerminated,
                    $dialog->callId,
                    "dialogue confirmé (tags {$dialog->callerTag} / {$dialog->calleeTag}) sans BYE abouti : "
                        . ($dialog->startedBeforeCapture() ? 'vu dès ' : 'ouvert par ') . self::describe($start)
                        . ($last !== $start ? ', dernière requête ' . self::describe($last) : ''),
                    $last !== $start ? [$start, $last] : [$start],
                );
            }
            foreach ($dialog->requestsAfterEnd() as $late) {
                $end = $dialog->end();
                $findings[] = new Finding(
                    FindingKind::RequestAfterDialogEnd,
                    $dialog->callId,
                    self::describe($late) . ' après la fin du dialogue' . ($end !== null ? ' (' . self::describe($end) . ')' : ''),
                    $end !== null ? [$late, $end] : [$late],
                );
            }
        }
        foreach ($analysis->orphanResponses as $response) {
            $findings[] = new Finding(
                FindingKind::ResponseWithoutRequest,
                $response->sip->callId,
                self::describe($response) . " (CSeq {$response->sip->cseqNumber} {$response->sip->cseqMethod}) sans sa requête",
                [$response],
            );
        }
        foreach ($analysis->strayAcks as $ack) {
            $findings[] = new Finding(
                FindingKind::AckWithoutInvite,
                $ack->sip->callId,
                self::describe($ack) . " (CSeq {$ack->sip->cseqNumber}) sans INVITE ni dialogue correspondant",
                [$ack],
            );
        }
        usort($findings, static fn (Finding $a, Finding $b): int => $a->events[0]->index <=> $b->events[0]->index);

        return $findings;
    }

    /**
     * @param array<string, Dialog> $dialogs par clé
     *
     * @return list<Finding>
     */
    private static function transactionFindings(Transaction $transaction, array $dialogs): array
    {
        $findings = [];
        $request = $transaction->request;
        $callId = $transaction->callId();
        $finals = $transaction->finalResponses();

        if ($finals === []) {
            $provisional = $transaction->provisionalResponses();
            $last = $provisional === [] ? null : $provisional[\count($provisional) - 1];
            $findings[] = new Finding(
                FindingKind::NoFinalResponse,
                $callId,
                self::describe($request) . ' sans réponse finale' . ($last !== null ? ', dernière réponse ' . self::describe($last) : ', aucune réponse'),
                $last !== null ? [$request, $last] : [$request],
            );
        }

        if ($transaction->method() === 'INVITE') {
            $successes = $transaction->successResponses();
            foreach ($successes as $success) {
                $dialogKey = DialogKey::of($success->sip);
                $dialog = $dialogKey !== null ? $dialogs[$dialogKey->value] ?? null : null;
                if ($dialog?->ackFor($success) === null) {
                    $findings[] = new Finding(
                        FindingKind::NoAckForSuccess,
                        $callId,
                        self::describe($success) . ' à ' . self::describe($request) . ' sans ACK',
                        [$success, $request],
                    );
                }
            }
            if ($finals !== [] && $successes === [] && $transaction->ack() === null) {
                $findings[] = new Finding(
                    FindingKind::NoAckForFailure,
                    $callId,
                    self::describe($finals[0]) . ' à ' . self::describe($request) . ' sans ACK',
                    [$finals[0], $request],
                );
            }
            $cancel = $transaction->cancel();
            $answeredAfter = array_values(array_filter($successes, static fn (SipEvent $s): bool => $cancel !== null && $s->index > $cancel->index));
            if ($cancel !== null && $answeredAfter !== []) {
                $findings[] = new Finding(
                    FindingKind::AnsweredAfterCancel,
                    $callId,
                    self::describe($answeredAfter[0]) . ' à ' . self::describe($request) . ' après ' . self::describe($cancel),
                    [$cancel, $answeredAfter[0]],
                );
            }
        }

        $retransmissions = $transaction->retransmissions();
        if ($retransmissions !== []) {
            $findings[] = new Finding(
                FindingKind::Retransmission,
                $callId,
                \count($retransmissions) . ' retransmission(s) dans la transaction ' . self::describe($request)
                    . ' : ' . implode(', ', array_map(self::describe(...), $retransmissions)),
                [$request, ...$retransmissions],
            );
        }

        return $findings;
    }

    /**
     * "INVITE #3 2026-12-16 10:00:01.234+00:00" : la méthode ou le statut, la référence, l'heure si connue.
     */
    public static function describe(SipEvent $event): string
    {
        $time = $event->captured->time?->format('Y-m-d H:i:s.vP');

        return $event->sip->summary() . ' ' . $event->reference() . ($time !== null ? " {$time}" : '');
    }
}
