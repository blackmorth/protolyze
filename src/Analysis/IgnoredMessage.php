<?php

declare(strict_types=1);

namespace Protolyze\Analysis;

use Protolyze\Capture\CapturedMessage;

/**
 * Message de la capture que l'analyse n'a pas pu rattacher, et pourquoi.
 */
final class IgnoredMessage
{
    public function __construct(
        public readonly CapturedMessage $captured,
        public readonly string $reason,
    ) {
    }
}
