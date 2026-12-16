<?php

declare(strict_types=1);

namespace Protolyze\Capture;

use UniversalMime\Exception\ParseException;
use UniversalMime\Parser\Stream\ResourceStream;
use UniversalMime\UniversalMime;

/**
 * Lit des messages collés les uns aux autres, comme sur une connexion TCP ou dans un fichier de messages bruts.
 * Universal-mime découpe d'après Content-Length et saute les CRLF de keep-alive (RFC 5626 §4.4.1).
 * Ce format n'a ni heure ni adresses : un journal horodaté se lit avec son propre lecteur, qui fournit des
 * CapturedMessage complets.
 */
final class ConcatenatedReader
{
    /**
     * @param resource $handle
     *
     * @return \Generator<int, CapturedMessage>
     *
     * @throws ParseException si un message est illisible : la suite du flux n'a alors plus de découpage sûr
     */
    public static function read($handle, string $name): \Generator
    {
        $stream = new ResourceStream($handle);
        for ($number = 1; !$stream->eof(); $number++) {
            $message = UniversalMime::parse($stream);
            if ($message->startLine === null && $message->headers->count() === 0) {
                return; // fin de flux après des CRLF
            }
            yield new CapturedMessage($message, origin: "{$name}#{$number}");
        }
    }

    /**
     * @return \Generator<int, CapturedMessage>
     *
     * @throws UnreadableCapture
     */
    public static function readFile(string $path): \Generator
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new UnreadableCapture("impossible d'ouvrir {$path}");
        }
        try {
            yield from self::read($handle, basename($path));
        } finally {
            fclose($handle);
        }
    }
}
