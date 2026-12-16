<?php

declare(strict_types=1);

namespace Protolyze\Tests\Output;

use PHPUnit\Framework\TestCase;
use Protolyze\Analysis\Analyzer;
use Protolyze\Output\JsonReport;
use Protolyze\Output\MermaidSequence;
use Protolyze\Output\TextReport;
use Protolyze\Tests\CaptureFixtures;

final class OutputTest extends TestCase
{
    public function testTextReportListsTransactionsAndFindings(): void
    {
        $text = TextReport::render(CaptureFixtures::analyze('no-ack'));

        self::assertStringContainsString('INVITE no-ack.sip#1 -> 200 OK no-ack.sip#2', $text);
        self::assertStringContainsString('[no-ack-for-2xx]', $text);
    }

    public function testJsonReportIsValidAndComplete(): void
    {
        $json = json_decode(JsonReport::render(CaptureFixtures::analyze('cancel-race')), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($json);
        self::assertSame(['transactions', 'dialogs', 'findings', 'ignored'], array_keys($json));
        self::assertSame('answered-after-cancel', self::firstFindingKind($json));
    }

    public function testMermaidUsesCaptureAddressesAndEscapes(): void
    {
        $analysis = Analyzer::analyze([
            CaptureFixtures::message(
                "MESSAGE sip:b@example.com SIP/2.0\nVia: SIP/2.0/UDP a.example.com;branch=z9hG4bK1\nFrom: <sip:a@example.com>;tag=1\nTo: <sip:b@example.com>\nCall-ID: m\nCSeq: 1 MESSAGE\nContent-Length: 0\n\n",
                '10.0.0.1:5060',
                'edge;1'
            ),
        ]);

        self::assertSame(<<<'MMD'
            sequenceDiagram
                participant P1 as 10.0.0.1:5060
                participant P2 as edge#59;1
                P1->>P2: MESSAGE (CSeq 1) #35;1
                Note over P1,P2: no-final-response

            MMD, MermaidSequence::render($analysis));
    }

    public function testCommandLine(): void
    {
        $output = shell_exec(\PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/../../bin/protolyze') . ' --format=json ' . escapeshellarg(__DIR__ . '/../fixtures/missing-bye.sip'));
        $json = json_decode((string) $output, true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame('dialog-not-terminated', self::firstFindingKind($json));
    }

    private static function firstFindingKind(mixed $json): mixed
    {
        foreach (['findings', 0, 'kind'] as $key) {
            self::assertIsArray($json);
            $json = $json[$key] ?? null;
        }

        return $json;
    }
}
