<?php

declare(strict_types=1);

namespace Protolyze\Sip;

/**
 * Valeur de From ou de To (RFC 3261 §20.20, §20.39) : l'URI et le tag qui identifie un côté du dialogue.
 */
final class NameAddress
{
    public function __construct(
        public readonly string $uri,
        public readonly ?string $tag,
    ) {
    }

    public static function parse(string $value): self
    {
        $tag = HeaderFields::parameters($value)['tag'] ?? null;
        // Sans chevrons, les ";" après l'URI sont des paramètres du champ, pas de l'URI (§20.10).
        $uri = preg_match('/<([^>]*)>/', $value, $match) === 1 ? $match[1] : HeaderFields::main($value);

        return new self(trim($uri), $tag !== '' ? $tag : null);
    }

    /**
     * Adresse sans schéma, port ni paramètres ("alice@example.com"), pour nommer un participant.
     */
    public function addressOfRecord(): string
    {
        $address = preg_replace(['/^[a-z][a-z0-9+.-]*:/i', '/:\d+$/'], '', explode(';', explode('?', $this->uri)[0])[0]);

        return strtolower($address ?? $this->uri);
    }
}
