<?php

declare(strict_types=1);

namespace Protolyze\Dialog;

use Protolyze\Sip\SipMessage;

/**
 * Call-ID et les deux tags (§12). Les tags sont triés : une requête de l'appelé, qui inverse From et To,
 * retombe sur le même dialogue.
 */
final class DialogKey
{
    private function __construct(public readonly string $value)
    {
    }

    public static function of(SipMessage $message): ?self
    {
        if ($message->from->tag === null || $message->to->tag === null) {
            return null;
        }
        $tags = [$message->from->tag, $message->to->tag];
        sort($tags);

        return new self(implode("\0", [$message->callId, ...$tags]));
    }
}
