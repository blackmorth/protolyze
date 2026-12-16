<?php

declare(strict_types=1);

namespace Protolyze\Analysis;

/**
 * Message de la capture que l'analyse n'a pas pu rattacher, et pourquoi.
 */
final class IgnoredMessage
{
    public function __construct(
        public readonly ?string $origin,
        public readonly string $reason,
    ) {
    }
}
