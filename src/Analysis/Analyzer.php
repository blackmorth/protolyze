<?php

declare(strict_types=1);

namespace Protolyze\Analysis;

use Protolyze\Capture\CapturedMessage;
use Protolyze\Capture\SipEvent;
use Protolyze\Dialog\Dialog;
use Protolyze\Dialog\DialogKey;
use Protolyze\Sip\InvalidSipMessage;
use Protolyze\Sip\SipMessage;
use Protolyze\Transaction\Transaction;
use Protolyze\Transaction\TransactionKey;

/**
 * Rattache chaque message à sa transaction et à son dialogue, dans l'ordre de la capture.
 * Les messages doivent arriver dans l'ordre où ils ont circulé ; un journal par élément se fusionne avant.
 */
final class Analyzer
{
    /**
     * Requêtes qui appartiennent à un dialogue INVITE. Vues sans le début du dialogue, elles le créent ;
     * un NOTIFY ou un MESSAGE en dialogue relève d'autres usages (RFC 6665…) que Protolyze ne suit pas.
     */
    private const INVITE_DIALOG_METHODS = ['INVITE', 'BYE', 'UPDATE', 'PRACK', 'INFO'];

    /** @var list<SipEvent> */
    private array $events = [];
    /** @var array<string, Transaction> */
    private array $transactions = [];
    /** @var array<string, Dialog> */
    private array $dialogs = [];
    /** @var array<int, list<Dialog>> dialogues créés par un INVITE, par spl_object_id de la transaction */
    private array $dialogsByInvite = [];
    /** @var list<SipEvent> */
    private array $orphanResponses = [];
    /** @var list<SipEvent> */
    private array $strayAcks = [];
    /** @var list<IgnoredMessage> */
    private array $ignored = [];

    /**
     * @param iterable<CapturedMessage> $capture
     */
    public static function analyze(iterable $capture): Analysis
    {
        $analyzer = new self();
        foreach ($capture as $captured) {
            $analyzer->add($captured);
        }

        return $analyzer->result();
    }

    public function add(CapturedMessage $captured): void
    {
        try {
            $sip = SipMessage::fromMessage($captured->message);
        } catch (InvalidSipMessage $e) {
            $this->ignored[] = new IgnoredMessage($captured, $e->getMessage());

            return;
        }
        $event = new SipEvent(\count($this->events), $captured, $sip);
        $this->events[] = $event;
        $sip->isRequest() ? $this->addRequest($event) : $this->addResponse($event);
    }

    public function result(): Analysis
    {
        return new Analysis(
            $this->events,
            array_values($this->transactions),
            array_values($this->dialogs),
            $this->orphanResponses,
            $this->strayAcks,
            $this->ignored,
        );
    }

    private function addRequest(SipEvent $request): void
    {
        $sip = $request->sip;
        if ($sip->method === 'ACK') {
            $this->addAck($request);

            return;
        }
        $key = TransactionKey::of($sip);
        if (isset($this->transactions[$key->value])) {
            $this->transactions[$key->value]->recordRetransmission($request);

            return;
        }
        $transaction = $this->transactions[$key->value] = new Transaction($key, $request);
        if ($sip->method === 'CANCEL') {
            ($this->transactions[TransactionKey::ofInvite($sip)->value] ?? null)?->recordCancel($request);

            return;
        }
        $dialogKey = DialogKey::of($sip);
        if ($dialogKey === null) {
            return;
        }
        $dialog = $this->dialogs[$dialogKey->value] ?? null;
        if ($dialog === null && \in_array($sip->method, self::INVITE_DIALOG_METHODS, true)) {
            $dialog = $this->dialogs[$dialogKey->value] = new Dialog(
                $dialogKey,
                $sip->callId,
                (string) $sip->from->tag,
                (string) $sip->to->tag,
                null
            );
        }
        $dialog?->addTransaction($transaction);
    }

    /**
     * L'ACK d'un échec appartient à la transaction INVITE ; celui d'un 2xx, au dialogue (§17.1.1.3, §13.2.2.4).
     */
    private function addAck(SipEvent $ack): void
    {
        $invite = $this->transactions[TransactionKey::ofInvite($ack->sip)->value] ?? null;
        if ($invite !== null && $invite->finalResponses() !== [] && $invite->successResponses() === []) {
            $invite->recordAck($ack);

            return;
        }
        $dialogKey = DialogKey::of($ack->sip);
        $dialog = $dialogKey !== null ? $this->dialogs[$dialogKey->value] ?? null : null;
        if ($dialog === null) {
            $this->strayAcks[] = $ack;

            return;
        }
        $dialog->recordAck($ack);
    }

    private function addResponse(SipEvent $response): void
    {
        $transaction = $this->transactions[TransactionKey::of($response->sip)->value] ?? null;
        if ($transaction === null) {
            $this->orphanResponses[] = $response;

            return;
        }
        if (!$transaction->recordResponse($response)) {
            return;
        }
        $status = (int) $response->sip->statusCode;
        if ($transaction->method() === 'INVITE' && $transaction->isOutOfDialog()) {
            $this->followInitialInvite($transaction, $response, $status);

            return;
        }
        $dialogKey = DialogKey::of($response->sip);
        $dialog = $dialogKey !== null ? $this->dialogs[$dialogKey->value] ?? null : null;
        $endsDialog = ($transaction->method() === 'BYE' && $status >= 200)
            || \in_array($status, [408, 481], true); // §12.2.1.2 : le dialogue n'existe plus en face
        if ($dialog !== null && $endsDialog) {
            $dialog->terminate($response);
        }
    }

    private function followInitialInvite(Transaction $invite, SipEvent $response, int $status): void
    {
        $sip = $response->sip;
        if ($status >= 300) {
            foreach ($this->dialogsByInvite[spl_object_id($invite)] ?? [] as $dialog) {
                $dialog->terminate($response);
            }

            return;
        }
        $dialogKey = DialogKey::of($sip);
        if ($dialogKey === null || $status === 100) {
            return;
        }
        $dialog = $this->dialogs[$dialogKey->value] ??= new Dialog(
            $dialogKey,
            $sip->callId,
            (string) $sip->from->tag,
            (string) $sip->to->tag,
            $invite
        );
        $dialog->addTransaction($invite);
        $this->dialogsByInvite[spl_object_id($invite)][] = $dialog;
        if ($status >= 200) {
            $dialog->confirm();
        }
    }
}
