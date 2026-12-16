<?php

declare(strict_types=1);

namespace Protolyze\Sip;

/**
 * Une valeur de Via (RFC 3261 §20.42) : par où la réponse doit revenir, et la branche qui nomme la transaction.
 */
final class Via
{
    /** Préfixe des branches conformes à la RFC 3261 (§8.1.1.7) : seules celles-là identifient une transaction. */
    public const MAGIC_COOKIE = 'z9hG4bK';

    public function __construct(
        public readonly string $transport, // "UDP", "TCP", "TLS", "WS"…
        public readonly string $sentBy,    // "host" ou "host:port", en minuscules
        public readonly ?string $branch,
    ) {
    }

    public static function parse(string $value): ?self
    {
        if (preg_match('~^\s*SIP\s*/\s*[\d.]+\s*/\s*([A-Za-z0-9-]+)\s+(.+)$~Ds', $value, $match) !== 1) {
            return null;
        }
        $branch = HeaderFields::parameters($match[2])['branch'] ?? null;

        return new self(strtoupper($match[1]), strtolower(HeaderFields::main($match[2])), $branch !== '' ? $branch : null);
    }

    public function hasRfc3261Branch(): bool
    {
        return $this->branch !== null && str_starts_with($this->branch, self::MAGIC_COOKIE);
    }
}
