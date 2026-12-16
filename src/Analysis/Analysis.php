<?php

declare(strict_types=1);

namespace Protolyze\Analysis;

use Protolyze\Capture\SipEvent;
use Protolyze\Dialog\Dialog;
use Protolyze\Dialog\DialogKey;
use Protolyze\Finding\Finding;
use Protolyze\Finding\FindingDetector;
use Protolyze\Sip\SipMessage;
use Protolyze\Transaction\Transaction;

/**
 * Résultat d'une analyse : la capture rangée en transactions et en dialogues, et les faits relevés.
 */
final class Analysis
{
    /** @var ?list<Finding> */
    private ?array $findings = null;
    /** @var ?array<string, Dialog> */
    private ?array $dialogsByKey = null;

    /**
     * @param list<SipEvent> $events
     * @param list<Transaction> $transactions
     * @param list<Dialog> $dialogs
     * @param list<SipEvent> $orphanResponses réponses dont la requête n'est pas dans la capture
     * @param list<SipEvent> $strayAcks ACK sans INVITE ni dialogue connus
     * @param list<IgnoredMessage> $ignored
     */
    public function __construct(
        public readonly array $events,
        public readonly array $transactions,
        public readonly array $dialogs,
        public readonly array $orphanResponses,
        public readonly array $strayAcks,
        public readonly array $ignored,
    ) {
    }

    /**
     * @return list<Finding>
     */
    public function findings(): array
    {
        return $this->findings ??= FindingDetector::detect($this);
    }

    /**
     * Dialogue auquel appartient un message, s'il porte les deux tags d'un dialogue connu.
     */
    public function dialogOf(SipMessage $message): ?Dialog
    {
        if ($this->dialogsByKey === null) {
            $this->dialogsByKey = [];
            foreach ($this->dialogs as $dialog) {
                $this->dialogsByKey[$dialog->key->value] = $dialog;
            }
        }
        $key = DialogKey::of($message);

        return $key !== null ? $this->dialogsByKey[$key->value] ?? null : null;
    }

    /**
     * @return list<string> dans l'ordre de première apparition
     */
    public function callIds(): array
    {
        return array_values(array_unique(array_map(static fn (SipEvent $event): string => $event->sip->callId, $this->events)));
    }
}
