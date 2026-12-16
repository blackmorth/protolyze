<?php

declare(strict_types=1);

namespace Protolyze\Tests;

use Protolyze\Analysis\Analysis;
use Protolyze\Analysis\Analyzer;
use Protolyze\Capture\CapturedMessage;
use Protolyze\Capture\ConcatenatedReader;
use Protolyze\Finding\Finding;
use UniversalMime\UniversalMime;

/**
 * Captures de test : tests/fixtures/*.sip sont des messages bruts collés, en CRLF.
 */
final class CaptureFixtures
{
    public static function analyze(string $fixture): Analysis
    {
        return Analyzer::analyze(ConcatenatedReader::readFile(__DIR__ . "/fixtures/{$fixture}.sip"));
    }

    /**
     * Message écrit en LF dans le test, envoyé en CRLF comme sur le réseau.
     */
    public static function message(string $text, ?string $source = null, ?string $destination = null): CapturedMessage
    {
        return new CapturedMessage(
            UniversalMime::parse(str_replace("\n", "\r\n", $text)),
            source: $source,
            destination: $destination,
        );
    }

    /**
     * @return list<string>
     */
    public static function findingKinds(Analysis $analysis): array
    {
        $kinds = array_map(static fn (Finding $finding): string => $finding->kind->value, $analysis->findings());
        sort($kinds);

        return $kinds;
    }
}
