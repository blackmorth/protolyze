<?php

declare(strict_types=1);

namespace Protolyze\Tests\Analysis;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Protolyze\Dialog\DialogState;
use Protolyze\Tests\CaptureFixtures;

final class ScenarioTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function scenarios(): iterable
    {
        yield 'appel complet (RFC 3665 §3.1)' => ['basic-call', []];
        yield 'BYE manquant' => ['missing-bye', ['dialog-not-terminated']];
        yield 'ACK du 2xx manquant' => ['no-ack', ['dialog-not-terminated', 'no-ack-for-2xx']];
        yield '2xx après CANCEL, formes compactes' => ['cancel-race', ['answered-after-cancel']];
        yield 'ACK perdu au second saut du proxy' => ['proxy', ['no-ack-for-2xx']];
        yield 'fourche puis INFO après BYE' => ['fork-then-late-info', ['no-final-response', 'request-after-dialog-end']];
        yield 'échec acquitté, RFC 2543, orphelins' => ['misc', ['ack-without-invite', 'no-final-response', 'response-without-request', 'retransmission']];
    }

    /**
     * @param list<string> $expectedKinds
     */
    #[DataProvider('scenarios')]
    public function testFindings(string $fixture, array $expectedKinds): void
    {
        self::assertSame($expectedKinds, CaptureFixtures::findingKinds(CaptureFixtures::analyze($fixture)));
    }

    public function testBasicCallEndsWithTheByeAnswer(): void
    {
        $analysis = CaptureFixtures::analyze('basic-call');

        self::assertCount(1, $analysis->dialogs);
        $dialog = $analysis->dialogs[0];
        self::assertSame(DialogState::Terminated, $dialog->state());
        self::assertSame('9fxced76sl', $dialog->callerTag);
        self::assertSame('8321234356', $dialog->calleeTag);
        self::assertSame(6, $dialog->end()?->index);
        self::assertSame(['INVITE', 'BYE'], array_map(static fn ($t) => $t->method(), $dialog->transactions()));
    }

    public function testEachProxyHopIsItsOwnTransactionInTheSameDialog(): void
    {
        $analysis = CaptureFixtures::analyze('proxy');

        self::assertCount(4, $analysis->transactions);
        self::assertCount(1, $analysis->dialogs);
        self::assertCount(4, $analysis->dialogs[0]->transactions());
    }

    public function testForkCreatesOneDialogPerCalleeTag(): void
    {
        $states = [];
        foreach (CaptureFixtures::analyze('fork-then-late-info')->dialogs as $dialog) {
            $states[$dialog->calleeTag] = $dialog->state();
        }

        self::assertSame(['b1' => DialogState::Terminated, 'b2' => DialogState::Early], $states);
    }

    public function testFailureAckBelongsToTheInviteTransaction(): void
    {
        $analysis = CaptureFixtures::analyze('misc');
        $invite = $analysis->transactions[0];

        self::assertSame(3, $invite->ack()?->index);
        self::assertSame(DialogState::Terminated, $analysis->dialogs[0]->state());
    }

    public function testRfc2543TransactionMatchesWithoutBranch(): void
    {
        $options = CaptureFixtures::analyze('misc')->transactions[1];

        self::assertSame('OPTIONS', $options->method());
        self::assertCount(1, $options->finalResponses());
    }

    public function testCancelIsLinkedToItsInvite(): void
    {
        $analysis = CaptureFixtures::analyze('cancel-race');

        self::assertSame(2, $analysis->transactions[0]->cancel()?->index);
        self::assertSame('CANCEL', $analysis->transactions[1]->method());
    }

    public function testRepeatedFieldsAreSharedNotCopied(): void
    {
        $events = CaptureFixtures::analyze('basic-call')->events;

        self::assertSame($events[0]->sip->from, $events[3]->sip->from);
        self::assertSame($events[0]->sip->topVia, $events[3]->sip->topVia);
    }

    public function testDialogSeenMidwayStartsBeforeCapture(): void
    {
        $analysis = \Protolyze\Analysis\Analyzer::analyze([CaptureFixtures::message(<<<'SIP'
            BYE sip:bob@example.com SIP/2.0
            Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKm1
            From: <sip:alice@example.com>;tag=a
            To: <sip:bob@example.com>;tag=b
            Call-ID: midway@example.com
            CSeq: 9 BYE
            Content-Length: 0


            SIP)]);

        self::assertTrue($analysis->dialogs[0]->startedBeforeCapture());
        // Sans réponse au BYE, rien ne dit que le dialogue s'est terminé.
        self::assertSame(['dialog-not-terminated', 'no-final-response'], CaptureFixtures::findingKinds($analysis));
    }
}
