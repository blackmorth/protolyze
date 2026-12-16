<?php

declare(strict_types=1);

namespace Protolyze\Capture;

use UniversalMime\Model\Message;

/**
 * Un message tel que la capture l'a vu. Tout sauf le message est facultatif : quand la source et la
 * destination manquent, les participants sont déduits de From et de To.
 */
final class CapturedMessage
{
    public function __construct(
        public readonly Message $message,
        public readonly ?\DateTimeImmutable $time = null,
        public readonly ?string $source = null,      // "10.0.0.1:5060", nom d'un serveur…
        public readonly ?string $destination = null,
        public readonly ?string $origin = null,      // où relire le message : "appel.log:1234"
    ) {
    }
}
