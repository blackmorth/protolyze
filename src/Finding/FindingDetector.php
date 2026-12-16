<?php

declare(strict_types=1);

namespace Protolyze\Finding;

use Protolyze\Analysis\Analysis;
use Protolyze\Capture\SipEvent;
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
        $findings = [];
        foreach ($analysis->transactions as $transaction) {
            array_push($findings, ...self::transactionFindings($transaction, $analysis));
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
                        . ($dialog->startedBeforeCapture() ? 'vu dès ' : 'ouvert par ') . $start->describe()
                        . ($last !== $start ? ', dernière requête ' . $last->describe() : ''),
                    $last !== $start ? [$start, $last] : [$start],
                );
            }
            foreach ($dialog->requestsAfterEnd() as $late) {
                $end = $dialog->end();
                $findings[] = new Finding(
                    FindingKind::RequestAfterDialogEnd,
                    $dialog->callId,
                    $late->describe() . ' après la fin du dialogue' . ($end !== null ? ' (' . $end->describe() . ')' : ''),
                    $end !== null ? [$late, $end] : [$late],
                );
            }
        }
        foreach ($analysis->orphanResponses as $response) {
            $findings[] = new Finding(
                FindingKind::ResponseWithoutRequest,
                $response->sip->callId,
                $response->describe() . " (CSeq {$response->sip->cseqNumber} {$response->sip->cseqMethod}) sans sa requête",
                [$response],
            );
        }
        foreach ($analysis->strayAcks as $ack) {
            $findings[] = new Finding(
                FindingKind::AckWithoutInvite,
                $ack->sip->callId,
                $ack->describe() . " (CSeq {$ack->sip->cseqNumber}) sans INVITE ni dialogue correspondant",
                [$ack],
            );
        }
        usort($findings, static fn (Finding $a, Finding $b): int => $a->events[0]->index <=> $b->events[0]->index);

        return $findings;
    }

    /**
     * @return list<Finding>
     */
    private static function transactionFindings(Transaction $transaction, Analysis $analysis): array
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
                $request->describe() . ' sans réponse finale' . ($last !== null ? ', dernière réponse ' . $last->describe() : ', aucune réponse'),
                $last !== null ? [$request, $last] : [$request],
            );
        }

        if ($transaction->method() === 'INVITE') {
            $successes = $transaction->successResponses();
            foreach ($successes as $success) {
                if ($analysis->dialogOf($success->sip)?->ackFor($success) === null) {
                    $findings[] = new Finding(
                        FindingKind::NoAckForSuccess,
                        $callId,
                        $success->describe() . ' à ' . $request->describe() . ' sans ACK',
                        [$success, $request],
                    );
                }
            }
            if ($finals !== [] && $successes === [] && $transaction->ack() === null) {
                $findings[] = new Finding(
                    FindingKind::NoAckForFailure,
                    $callId,
                    $finals[0]->describe() . ' à ' . $request->describe() . ' sans ACK',
                    [$finals[0], $request],
                );
            }
            $cancel = $transaction->cancel();
            $answeredAfter = array_values(array_filter($successes, static fn (SipEvent $s): bool => $cancel !== null && $s->index > $cancel->index));
            if ($cancel !== null && $answeredAfter !== []) {
                $findings[] = new Finding(
                    FindingKind::AnsweredAfterCancel,
                    $callId,
                    $answeredAfter[0]->describe() . ' à ' . $request->describe() . ' après ' . $cancel->describe(),
                    [$cancel, $answeredAfter[0]],
                );
            }
        }

        $retransmissions = $transaction->retransmissions();
        if ($retransmissions !== []) {
            $findings[] = new Finding(
                FindingKind::Retransmission,
                $callId,
                \count($retransmissions) . ' retransmission(s) dans la transaction ' . $request->describe()
                    . ' : ' . implode(', ', array_map(static fn (SipEvent $event): string => $event->describe(), $retransmissions)),
                [$request, ...$retransmissions],
            );
        }

        return $findings;
    }
}
