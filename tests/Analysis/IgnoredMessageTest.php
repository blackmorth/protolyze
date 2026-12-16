<?php

declare(strict_types=1);

namespace Protolyze\Tests\Analysis;

use PHPUnit\Framework\TestCase;
use Protolyze\Analysis\Analyzer;
use Protolyze\Tests\CaptureFixtures;

final class IgnoredMessageTest extends TestCase
{
    public function testNonSipAndIncompleteMessagesAreSetAsideWithTheirReason(): void
    {
        $analysis = Analyzer::analyze([
            CaptureFixtures::message("GET / HTTP/1.1\nHost: example.com\n\n"),
            CaptureFixtures::message("OPTIONS sip:example.com SIP/2.0\nVia: SIP/2.0/UDP a.example.com;branch=z9hG4bK1\nFrom: <sip:a@example.com>;tag=1\nTo: <sip:example.com>\nCSeq: 1 OPTIONS\nContent-Length: 0\n\n"),
        ]);

        self::assertSame([], $analysis->events);
        self::assertSame(['pas un message SIP', 'champ Call-ID absent'], array_map(static fn ($i) => $i->reason, $analysis->ignored));
    }
}
